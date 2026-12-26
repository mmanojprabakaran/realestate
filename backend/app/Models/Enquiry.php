<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enquiry extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => EnquiryStatus::class,
            'budget' => 'float',
            'is_duplicate' => 'boolean',
            'preferred_contact_date' => 'date',
            'assigned_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'next_followup_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function buyer(): BelongsTo { return $this->belongsTo(User::class, 'buyer_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function source(): BelongsTo { return $this->belongsTo(EnquirySource::class, 'source_id'); }
    public function closer(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
    public function duplicateOf(): BelongsTo { return $this->belongsTo(self::class, 'duplicate_of_id'); }
    public function assignments(): HasMany { return $this->hasMany(EnquiryAssignment::class)->latest('id'); }
    public function statusHistory(): HasMany { return $this->hasMany(EnquiryStatusHistory::class)->latest('id'); }
    public function activities(): HasMany { return $this->hasMany(EnquiryActivity::class)->latest('activity_at')->latest('id'); }
    public function followups(): HasMany { return $this->hasMany(Followup::class)->latest('scheduled_at'); }
    public function siteVisits(): HasMany { return $this->hasMany(SiteVisit::class)->latest('scheduled_at'); }
    public function closures(): HasMany { return $this->hasMany(DealClosure::class)->latest('id'); }
    public function activeClosure(): HasOne { return $this->hasOne(DealClosure::class)->where('is_active', true)->latestOfMany(); }

    /** Restricts CRM enquiry visibility to what the staff member is permitted to see. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('enquiries.view_all')) {
            return $query;
        }
        if ($user->hasPermission('enquiries.view_team')) {
            $teamIds = EmployeeProfile::where('manager_id', $user->id)->pluck('user_id')->push($user->id)->all();

            return $query->where(fn (Builder $q) => $q->whereIn('assigned_to', $teamIds)->orWhereNull('assigned_to'));
        }

        return $query->where('assigned_to', $user->id);
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isBuyer()) {
            return $this->buyer_id === $user->id;
        }
        if ($user->hasPermission('enquiries.view_all')) {
            return true;
        }
        if ($user->hasPermission('enquiries.view_team')) {
            $teamIds = EmployeeProfile::where('manager_id', $user->id)->pluck('user_id')->push($user->id)->all();

            return $this->assigned_to === null || in_array($this->assigned_to, $teamIds, true);
        }

        return $this->assigned_to === $user->id;
    }
}
