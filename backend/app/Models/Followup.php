<?php

namespace App\Models;

use App\Enums\FollowupStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Followup extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => FollowupStatus::class,
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'day_reminder_sent_at' => 'datetime',
            'due_reminder_sent_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
        ];
    }

    public function enquiry(): BelongsTo { return $this->belongsTo(Enquiry::class); }
    public function buyer(): BelongsTo { return $this->belongsTo(User::class, 'buyer_id'); }
    public function employee(): BelongsTo { return $this->belongsTo(User::class, 'employee_id'); }
    public function type(): BelongsTo { return $this->belongsTo(FollowupType::class, 'followup_type_id'); }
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

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', FollowupStatus::PENDING->value);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->pending()->where('scheduled_at', '<', now());
    }

    public function scopeDueToday(Builder $query): Builder
    {
        $start = now(business_tz())->startOfDay()->utc();
        $end = now(business_tz())->endOfDay()->utc();

        return $query->pending()->whereBetween('scheduled_at', [$start, $end]);
    }
}
