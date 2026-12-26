<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\PropertyStatus;
use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => PropertyStatus::class,
            'publication_status' => PublicationStatus::class,
            'availability_status' => AvailabilityStatus::class,
            'is_corner_plot' => 'boolean',
            'patta_available' => 'boolean',
            'water_available' => 'boolean',
            'electricity_available' => 'boolean',
            'drainage_available' => 'boolean',
            'has_lift' => 'boolean',
            'is_negotiable' => 'boolean',
            'is_featured' => 'boolean',
            'land_area' => 'float',
            'land_area_sqft' => 'float',
            'expected_price' => 'float',
            'monthly_rent' => 'float',
            'advance_amount' => 'float',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo { return $this->belongsTo(User::class, 'seller_id'); }
    public function category(): BelongsTo { return $this->belongsTo(PropertyCategory::class, 'category_id'); }
    public function type(): BelongsTo { return $this->belongsTo(PropertyType::class, 'type_id'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function location(): HasOne { return $this->hasOne(PropertyLocation::class); }
    public function contact(): HasOne { return $this->hasOne(PropertyContact::class); }
    public function amenities(): BelongsToMany { return $this->belongsToMany(PropertyAmenity::class, 'property_amenity_mapping', 'property_id', 'amenity_id'); }
    public function images(): HasMany { return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id'); }
    public function videos(): HasMany { return $this->hasMany(PropertyVideo::class)->orderBy('sort_order')->orderBy('id'); }
    public function documents(): HasMany { return $this->hasMany(PropertyDocument::class)->latest('id'); }
    public function approvals(): HasMany { return $this->hasMany(PropertyApproval::class)->latest('id'); }
    public function statusHistory(): HasMany { return $this->hasMany(PropertyStatusHistory::class)->latest('id'); }
    public function favorites(): HasMany { return $this->hasMany(PropertyFavorite::class); }
    public function requests(): HasMany { return $this->hasMany(PropertyRequest::class)->latest('id'); }
    public function enquiries(): HasMany { return $this->hasMany(Enquiry::class)->latest('id'); }

    /** Only admin-approved, published, and publicly available listings appear on the public website. */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', PropertyStatus::APPROVED->value)
            ->where('publication_status', PublicationStatus::PUBLISHED->value)
            ->whereIn('availability_status', AvailabilityStatus::publiclyListable());
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === PropertyStatus::APPROVED
            && $this->publication_status === PublicationStatus::PUBLISHED
            && in_array($this->availability_status->value, AvailabilityStatus::publiclyListable(), true);
    }

    public function mainImageUrl(): string
    {
        $img = $this->images->firstWhere('kind', 'MAIN') ?? $this->images->first();

        return $img ? $img->url() : 'https://placehold.co/800x550/0b1f3a/c89b3c?text='.urlencode($this->property_code ?: 'SANVEEN');
    }

    /** Main image first, then the gallery in display order. */
    public function orderedImages(): \Illuminate\Support\Collection
    {
        return $this->images->sortBy(fn (PropertyImage $img) => [$img->kind === 'MAIN' ? 0 : 1, $img->sort_order, $img->id])->values();
    }

    /** Monthly rent for rent/lease listings, otherwise the expected price. */
    public function displayPrice(): float
    {
        return in_array($this->listing_type, ['RENT', 'LEASE'], true) && $this->monthly_rent
            ? (float) $this->monthly_rent
            : (float) $this->expected_price;
    }

    public function displayLocation(): string
    {
        $loc = $this->location;
        if (! $loc) {
            return '—';
        }
        $parts = array_filter([
            $loc->locality_name ?: $loc->locality?->name,
            $loc->city_name ?: $loc->city?->name,
            $loc->district?->name,
            $loc->state?->name,
        ]);

        return implode(', ', array_unique($parts)) ?: '—';
    }
}
