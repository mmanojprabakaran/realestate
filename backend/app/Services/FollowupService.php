<?php

namespace App\Services;

use App\Enums\FollowupStatus;
use App\Exceptions\BusinessException;
use App\Models\Enquiry;
use App\Models\Followup;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FollowupService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {
    }

    public function create(Enquiry $enquiry, User $actor, array $data): Followup
    {
        $scheduled = to_utc($data['scheduled_at']);
        $employeeId = (int) ($data['employee_id'] ?? $enquiry->assigned_to ?? $actor->id);

        $followup = DB::transaction(function () use ($enquiry, $actor, $data, $scheduled, $employeeId) {
            $followup = $enquiry->followups()->create([
                'buyer_id' => $enquiry->buyer_id,
                'employee_id' => $employeeId,
                'followup_type_id' => $data['followup_type_id'] ?? null,
                'scheduled_at' => $scheduled,
                'description' => $data['description'] ?? null,
                'previous_discussion' => $data['previous_discussion'] ?? null,
                'expected_action' => $data['expected_action'] ?? null,
                'priority' => $data['priority'] ?? $enquiry->priority,
                'status' => FollowupStatus::PENDING,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $enquiry->update(['next_followup_at' => $scheduled, 'updated_by' => $actor->id]);

            return $followup;
        });

        $this->audit->log('followup.created', $followup, "Follow-up scheduled for {$enquiry->enquiry_number}");
        if ($employee = User::find($employeeId)) {
            $this->notifications->notify($employee, 'employee.followup_created', [
                'enquiry_number' => $enquiry->enquiry_number, 'scheduled_at' => local_time($scheduled),
            ], 'followup', $followup->id);
        }

        return $followup;
    }

    /** Complete a follow-up with mandatory discussion remarks, optionally creating the next follow-up. */
    public function complete(Followup $followup, User $actor, string $remarks, ?array $next = null): Followup
    {
        if ($followup->status !== FollowupStatus::PENDING) {
            throw new BusinessException('Only pending follow-ups can be completed.', 422);
        }

        DB::transaction(function () use ($followup, $actor, $remarks, $next) {
            $followup->update([
                'status' => FollowupStatus::COMPLETED,
                'completion_remarks' => $remarks,
                'completed_at' => now(),
                'updated_by' => $actor->id,
            ]);

            $followup->enquiry->activities()->create([
                'activity_type' => 'CALL',
                'activity_at' => now(),
                'contact_person' => $followup->enquiry->buyer_name,
                'internal_remarks' => "Follow-up completed: {$remarks}",
                'next_followup_at' => ! empty($next['scheduled_at']) ? to_utc($next['scheduled_at']) : null,
                'next_followup_notes' => $next['description'] ?? null,
                'created_by' => $actor->id,
            ]);

            if (! empty($next['scheduled_at'])) {
                $this->create($followup->enquiry, $actor, [
                    'scheduled_at' => $next['scheduled_at'],
                    'followup_type_id' => $next['followup_type_id'] ?? $followup->followup_type_id,
                    'description' => $next['description'] ?? null,
                    'previous_discussion' => $remarks,
                    'priority' => $next['priority'] ?? $followup->priority,
                ]);
            } else {
                $nextPending = $followup->enquiry->followups()->pending()->orderBy('scheduled_at')->value('scheduled_at');
                $followup->enquiry->update(['next_followup_at' => $nextPending, 'last_contacted_at' => now()]);
            }
        });

        $this->audit->log('followup.completed', $followup, "Follow-up #{$followup->id} completed");

        return $followup->fresh();
    }

    /** Rescheduling never deletes history: closes the old row as RESCHEDULED and creates a new PENDING row. */
    public function reschedule(Followup $followup, User $actor, string $newScheduledAt, ?string $reason = null): Followup
    {
        if ($followup->status !== FollowupStatus::PENDING) {
            throw new BusinessException('Only pending follow-ups can be rescheduled.', 422);
        }

        $new = DB::transaction(function () use ($followup, $actor, $newScheduledAt, $reason) {
            $followup->update([
                'status' => FollowupStatus::RESCHEDULED,
                'completion_remarks' => $reason ?: 'Rescheduled',
                'updated_by' => $actor->id,
            ]);

            $scheduled = to_utc($newScheduledAt);
            $new = $followup->enquiry->followups()->create([
                'buyer_id' => $followup->buyer_id,
                'employee_id' => $followup->employee_id,
                'followup_type_id' => $followup->followup_type_id,
                'scheduled_at' => $scheduled,
                'description' => $followup->description,
                'previous_discussion' => $reason ?: $followup->previous_discussion,
                'expected_action' => $followup->expected_action,
                'priority' => $followup->priority,
                'status' => FollowupStatus::PENDING,
                'rescheduled_from_id' => $followup->id,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $followup->enquiry->update(['next_followup_at' => $scheduled, 'updated_by' => $actor->id]);

            return $new;
        });

        $this->audit->log('followup.rescheduled', $new, "Follow-up #{$followup->id} rescheduled to #{$new->id}");

        return $new;
    }

    public function cancel(Followup $followup, User $actor, string $reason): Followup
    {
        if ($followup->status !== FollowupStatus::PENDING) {
            throw new BusinessException('Only pending follow-ups can be cancelled.', 422);
        }
        $followup->update(['status' => FollowupStatus::CANCELLED, 'cancel_reason' => $reason, 'updated_by' => $actor->id]);
        $this->audit->log('followup.cancelled', $followup, "Follow-up #{$followup->id} cancelled");

        return $followup->fresh();
    }
}
