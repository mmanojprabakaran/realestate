<?php

namespace App\Models;

use App\Models\Concerns\IsMaster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MasterOption extends Model
{
    use IsMaster;

    public const GROUPS = [
        'listing_type' => 'Listing Types',
        'area_unit' => 'Land Area Units',
        'facing' => 'Facing',
        'approval_type' => 'Property Approval Types',
        'priority' => 'Priorities',
        'ownership_type' => 'Ownership Types',
        'road_type' => 'Road Types',
        'road_width_unit' => 'Road Width Units',
        'built_up_unit' => 'Built-up Area Units',
        'furnishing' => 'Furnishing Status',
        'construction_status' => 'Construction Status',
        'price_type' => 'Price Types',
        'contact_relationship' => 'Contact Relationship',
        'payment_status' => 'Payment Status',
        'contact_time' => 'Preferred Contact Times',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['factor' => 'float'];
    }

    protected static function booted(): void
    {
        static::saved(fn (self $o) => Cache::forget("master_options.{$o->group}"));
        static::deleted(fn (self $o) => Cache::forget("master_options.{$o->group}"));
    }

    public function scopeGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    /** Active options for a group as code => label, cached. */
    public static function optionsFor(string $group): Collection
    {
        return Cache::remember("master_options.{$group}", 3600, fn () => static::group($group)->active()->ordered()->get())
            ->pluck('label', 'code');
    }

    /** @return list<string> */
    public static function codesFor(string $group): array
    {
        return static::optionsFor($group)->keys()->all();
    }

    public static function factorFor(string $group, ?string $code): ?float
    {
        if ($code === null) {
            return null;
        }

        return Cache::remember("master_options.{$group}", 3600, fn () => static::group($group)->active()->ordered()->get())
            ->firstWhere('code', $code)?->factor;
    }
}
