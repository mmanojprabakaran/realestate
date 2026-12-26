<?php

namespace App\Models;

use App\Enums\SiteVisitStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteVisit extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => SiteVisitStatus::class,
            'scheduled_at' => 'datetime',
            'next_followup_at' => 'datetime',
            'completed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function enquiry(): BelongsTo { return $this->belongsTo(Enquiry::class); }
    public function buyer(): BelongsTo { return $this->belongsTo(User::class, 'buyer_id'); }
    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function employee(): BelongsTo { return $this->belongsTo(User::class, 'employee_id'); }
    public function rescheduledFrom(): BelongsTo { return $this->belongsTo(self::class, 'rescheduled_from_id'); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('enquiries.view_all')) {
            return $query;
        }
        if ($user->hasPermission('enquiries.view_team')) {
            $teamIds = EmployeeProfile::where('manager_id', $user->id)->pluck('user_id')->push($user->id)->all();

            return $query->whereIn('employee_id', $teamIds);
        }

        return $query->where('employee_id', $user->id);
    }
}
