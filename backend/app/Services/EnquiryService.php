<?php

namespace App\Services;

use App\Enums\EnquiryStatus;
use App\Exceptions\BusinessException;
use App\Models\DealClosure;
use App\Models\Enquiry;
use App\Models\EnquiryActivity;
use App\Models\EnquirySource;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EnquiryService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
        private readonly SettingService $settings,
    ) {
    }

    /** Submit a new enquiry (logged-in buyer on website, or staff logging a phone/walk-in enquiry). */
    public function submit(User $buyer, ?Property $property, array $data, ?User $createdBy = null): Enquiry
    {
        if ($property && ! $property->isPubliclyVisible() && ! $createdBy?->isStaff()) {
            throw new BusinessException('This property is no longer available for enquiry.', 422);
        }

        $windowDays = (int) $this->settings->get('duplicate_enquiry_days', 30);
        $duplicate = $property ? Enquiry::where('buyer_id', $buyer->id)
            ->where('property_id', $property->id)
            ->where('created_at', '>=', now()->subDays($windowDays))
            ->latest('id')
            ->first() : null;

        $sourceId = $data['source_id'] ?? EnquirySource::where('code', EnquirySource::WEBSITE)->value('id');

        $enquiry = DB::transaction(function () use ($buyer, $property, $data, $createdBy, $duplicate, $sourceId) {
            $enquiry = Enquiry::create([
                'enquiry_number' => 'TMP-'.uniqid(),
                'property_id' => $property?->id,
                'buyer_id' => $buyer->id,
                'buyer_name' => $data['buyer_name'] ?? $buyer->name,
                'buyer_mobile' => $data['buyer_mobile'] ?? $buyer->mobile,
                'buyer_email' => $data['buyer_email'] ?? $buyer->email,
                'enquiry_type' => $data['enquiry_type'] ?? ($property?->listing_type === 'SALE' ? 'PURCHASE' : ($property?->listing_type ?? 'PURCHASE')),
                'budget' => $data['budget'] ?? null,
                'interested_area' => $data['interested_area'] ?? null,
                'message' => $data['message'] ?? null,
                'preferred_contact_time' => $data['preferred_contact_time'] ?? null,
                'preferred_contact_date' => $data['preferred_contact_date'] ?? null,
                'source_id' => $sourceId,
                'status' => EnquiryStatus::NEW,
                'priority' => $data['priority'] ?? 'MEDIUM',
                'is_duplicate' => $duplicate !== null,
                'duplicate_of_id' => $duplicate?->id,
                'created_by' => $createdBy?->id ?? $buyer->id,
                'updated_by' => $createdBy?->id ?? $buyer->id,
            ]);

            $enquiry->update(['enquiry_number' => config('realestate.codes.enquiry_prefix', 'ENQ-').(10000 + $enquiry->id)]);

            $enquiry->statusHistory()->create([
                'from_status' => null, 'to_status' => EnquiryStatus::NEW->value,
                'remarks' => $duplicate ? "Duplicate of {$duplicate->enquiry_number}" : 'Enquiry received',
                'changed_by' => $createdBy?->id ?? $buyer->id,
            ]);

            $enquiry->activities()->create([
                'activity_type' => 'STATUS',
                'activity_at' => now(),
                'internal_remarks' => 'Enquiry submitted'.($property ? " for {$property->property_code}" : '').'.',
                'is_system' => true,
                'created_by' => $createdBy?->id ?? $buyer->id,
            ]);

            return $enquiry;
        });

        $this->audit->log('enquiry.created', $enquiry, "Enquiry {$enquiry->enquiry_number} created");

        $vals = [
            'enquiry_number' => $enquiry->enquiry_number,
            'buyer_name' => $enquiry->buyer_name,
            'property_code' => $property?->property_code ?? 'General',
        ];
        $this->notifications->notifyStaffWithPermission(['enquiries.view_all', 'enquiries.assign'], 'admin.new_enquiry', $vals, 'enquiry', $enquiry->id,
            'New enquiry', "{$enquiry->enquiry_number} from {$enquiry->buyer_name}");
        $this->notifications->notify($buyer, 'buyer.enquiry_submitted', $vals, 'enquiry', $enquiry->id,
            'Enquiry received', "Your enquiry {$enquiry->enquiry_number} has been received.");

        return $enquiry->fresh(['property', 'buyer', 'source']);
    }

    public function assign(Enquiry $enquiry, User $employee, User $assignedBy, ?string $remarks = null): Enquiry
    {
        if (! $employee->isStaff() || ! $employee->isActive()) {
            throw new BusinessException('Selected user is not an active staff member.', 422);
        }

        DB::transaction(function () use ($enquiry, $employee, $assignedBy, $remarks) {
            $enquiry->assignments()->where('is_current', true)->update(['is_current' => false, 'released_at' => now()]);
            $enquiry->assignments()->create([
                'employee_id' => $employee->id,
                'assigned_by' => $assignedBy->id,
                'assigned_at' => now(),
                'remarks' => $remarks,
                'is_current' => true,
            ]);

            $oldStatus = $enquiry->status->value;
            $newStatus = in_array($enquiry->status, [EnquiryStatus::NEW, EnquiryStatus::PENDING_REVIEW], true)
                ? EnquiryStatus::ASSIGNED
                : $enquiry->status;

            $enquiry->update([
                'assigned_to' => $employee->id,
                'assigned_at' => now(),
                'status' => $newStatus,
                'updated_by' => $assignedBy->id,
            ]);

            if ($oldStatus !== $newStatus->value) {
                $enquiry->statusHistory()->create([
                    'from_status' => $oldStatus, 'to_status' => $newStatus->value,
                    'remarks' => "Assigned to {$employee->name}", 'changed_by' => $assignedBy->id,
                ]);
            }

            $enquiry->activities()->create([
                'activity_type' => 'ASSIGNMENT',
                'activity_at' => now(),
                'internal_remarks' => "Assigned to {$employee->name}.".($remarks ? " Remarks: {$remarks}" : ''),
                'is_system' => true,
                'created_by' => $assignedBy->id,
            ]);
        });

        $this->audit->log('enquiry.assigned', $enquiry, "{$enquiry->enquiry_number} assigned to {$employee->name}");
        $this->notifications->notify($employee, 'employee.enquiry_assigned', [
            'enquiry_number' => $enquiry->enquiry_number, 'buyer_name' => $enquiry->buyer_name,
        ], 'enquiry', $enquiry->id);

        return $enquiry->fresh(['assignee']);
    }

    /** Append-only CRM activity. Never overwrites previous records. */
    public function addActivity(Enquiry $enquiry, User $actor, array $data): EnquiryActivity
    {
        return DB::transaction(function () use ($enquiry, $actor, $data) {
            $activityAt = ! empty($data['activity_at']) ? to_utc($data['activity_at']) : now();
            $nextFollowup = ! empty($data['next_followup_at']) ? to_utc($data['next_followup_at']) : null;

            $activity = $enquiry->activities()->create([
                'activity_type' => $data['activity_type'],
                'activity_at' => $activityAt,
                'contact_person' => $data['contact_person'] ?? $enquiry->buyer_name,
                'call_outcome' => $data['call_outcome'] ?? null,
                'customer_feedback' => $data['customer_feedback'] ?? null,
                'customer_requirements' => $data['customer_requirements'] ?? null,
                'discussed_budget' => $data['discussed_budget'] ?? null,
                'discussed_property_id' => $data['discussed_property_id'] ?? $enquiry->property_id,
                'internal_remarks' => $data['internal_remarks'] ?? null,
                'next_followup_at' => $nextFollowup,
                'next_followup_notes' => $data['next_followup_notes'] ?? null,
                'is_system' => false,
                'created_by' => $actor->id,
            ]);

            $updates = ['last_contacted_at' => $activityAt, 'updated_by' => $actor->id];
            if ($nextFollowup) {
                $updates['next_followup_at'] = $nextFollowup;
                $enquiry->followups()->create([
                    'buyer_id' => $enquiry->buyer_id,
                    'employee_id' => $enquiry->assigned_to ?? $actor->id,
                    'scheduled_at' => $nextFollowup,
                    'description' => $data['next_followup_notes'] ?? 'Scheduled from CRM activity',
                    'previous_discussion' => $data['customer_feedback'] ?? $data['internal_remarks'] ?? null,
                    'priority' => $enquiry->priority,
                    'status' => 'PENDING',
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            }

            if (in_array($enquiry->status, [EnquiryStatus::NEW, EnquiryStatus::PENDING_REVIEW, EnquiryStatus::ASSIGNED], true)) {
                $old = $enquiry->status->value;
                $updates['status'] = EnquiryStatus::CONTACTED;
                $enquiry->statusHistory()->create(['from_status' => $old, 'to_status' => EnquiryStatus::CONTACTED->value, 'remarks' => 'First contact logged', 'changed_by' => $actor->id]);
            }

            $enquiry->update($updates);

            return $activity;
        });
    }

    public function updateStatus(Enquiry $enquiry, User $actor, EnquiryStatus $newStatus, ?string $remarks = null): Enquiry
    {
        if ($enquiry->status->isTerminal()) {
            throw new BusinessException('This enquiry is closed. Reopen it first if you have permission.', 422);
        }
        if ($newStatus->isTerminal()) {
            throw new BusinessException('Use the Mark Won or Mark Lost form to close an enquiry.', 422);
        }

        $old = $enquiry->status->value;
        DB::transaction(function () use ($enquiry, $actor, $old, $newStatus, $remarks) {
            $enquiry->update(['status' => $newStatus, 'updated_by' => $actor->id]);
            $enquiry->statusHistory()->create(['from_status' => $old, 'to_status' => $newStatus->value, 'remarks' => $remarks, 'changed_by' => $actor->id]);
            $enquiry->activities()->create([
                'activity_type' => 'STATUS',
                'activity_at' => now(),
                'internal_remarks' => "Status changed from {$old} to {$newStatus->value}.".($remarks ? " {$remarks}" : ''),
                'is_system' => true,
                'created_by' => $actor->id,
            ]);
        });

        $this->audit->log('enquiry.status_updated', $enquiry, "{$enquiry->enquiry_number}: {$old} -> {$newStatus->value}");
        if ($enquiry->buyer) {
            $this->notifications->notify($enquiry->buyer, 'buyer.enquiry_status', [
                'enquiry_number' => $enquiry->enquiry_number, 'status' => $newStatus->label(),
            ], 'enquiry', $enquiry->id);
        }

        return $enquiry->fresh();
    }

    public function markWon(Enquiry $enquiry, User $actor, array $data): DealClosure
    {
        if ($enquiry->status->isTerminal()) {
            throw new BusinessException('Enquiry is already closed.', 422);
        }

        $deal = DB::transaction(function () use ($enquiry, $actor, $data) {
            $old = $enquiry->status->value;
            $deal = $enquiry->closures()->create([
                'outcome' => 'WON',
                'property_id' => $data['property_id'] ?? $enquiry->property_id,
                'buyer_id' => $enquiry->buyer_id,
                'final_price' => $data['final_price'],
                'negotiation_details' => $data['negotiation_details'] ?? null,
                'booking_amount' => $data['booking_amount'] ?? null,
                'booking_date' => $data['booking_date'] ?? null,
                'closure_date' => $data['closure_date'] ?? now(business_tz())->toDateString(),
                'payment_status' => $data['payment_status'] ?? 'PENDING',
                'commission_amount' => $data['commission_amount'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'is_active' => true,
                'closed_by' => $actor->id,
            ]);

            $enquiry->update(['status' => EnquiryStatus::WON, 'closed_at' => now(), 'closed_by' => $actor->id, 'updated_by' => $actor->id]);
            $enquiry->statusHistory()->create(['from_status' => $old, 'to_status' => EnquiryStatus::WON->value, 'remarks' => $data['remarks'] ?? 'Marked WON', 'changed_by' => $actor->id]);
            $enquiry->activities()->create([
                'activity_type' => 'STATUS', 'activity_at' => now(),
                'internal_remarks' => 'Enquiry marked WON. Final price: '.money($data['final_price']),
                'is_system' => true, 'created_by' => $actor->id,
            ]);

            return $deal;
        });

        $this->audit->log('enquiry.won', $enquiry, "{$enquiry->enquiry_number} marked WON");
        $this->notifications->notifyStaffWithPermission(['enquiries.view_all', 'enquiries.view_team'], 'admin.enquiry_closed', [
            'enquiry_number' => $enquiry->enquiry_number, 'outcome' => 'WON', 'closed_by' => $actor->name,
        ], 'enquiry', $enquiry->id);

        return $deal;
    }

    public function markLost(Enquiry $enquiry, User $actor, array $data): DealClosure
    {
        if ($enquiry->status->isTerminal()) {
            throw new BusinessException('Enquiry is already closed.', 422);
        }

        $deal = DB::transaction(function () use ($enquiry, $actor, $data) {
            $old = $enquiry->status->value;
            $deal = $enquiry->closures()->create([
                'outcome' => 'LOST',
                'property_id' => $enquiry->property_id,
                'buyer_id' => $enquiry->buyer_id,
                'closure_date' => $data['closure_date'] ?? now(business_tz())->toDateString(),
                'lost_reason_id' => $data['lost_reason_id'],
                'competitor_details' => $data['competitor_details'] ?? null,
                'customer_feedback' => $data['customer_feedback'] ?? null,
                'final_discussion' => $data['final_discussion'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'is_active' => true,
                'closed_by' => $actor->id,
            ]);

            $enquiry->update(['status' => EnquiryStatus::LOST, 'closed_at' => now(), 'closed_by' => $actor->id, 'updated_by' => $actor->id]);
            $enquiry->statusHistory()->create(['from_status' => $old, 'to_status' => EnquiryStatus::LOST->value, 'remarks' => $data['final_discussion'] ?? 'Marked LOST', 'changed_by' => $actor->id]);
            $enquiry->activities()->create([
                'activity_type' => 'STATUS', 'activity_at' => now(),
                'internal_remarks' => 'Enquiry marked LOST. '.($data['final_discussion'] ?? ''),
                'is_system' => true, 'created_by' => $actor->id,
            ]);

            return $deal;
        });

        $this->audit->log('enquiry.lost', $enquiry, "{$enquiry->enquiry_number} marked LOST");
        $this->notifications->notifyStaffWithPermission(['enquiries.view_all', 'enquiries.view_team'], 'admin.enquiry_closed', [
            'enquiry_number' => $enquiry->enquiry_number, 'outcome' => 'LOST', 'closed_by' => $actor->name,
        ], 'enquiry', $enquiry->id);

        return $deal;
    }

    public function reopen(Enquiry $enquiry, User $actor, string $reason): Enquiry
    {
        if (! $enquiry->status->isTerminal()) {
            throw new BusinessException('Only closed enquiries can be reopened.', 422);
        }

        DB::transaction(function () use ($enquiry, $actor, $reason) {
            $old = $enquiry->status->value;
            $enquiry->closures()->where('is_active', true)->update([
                'is_active' => false, 'reopened_at' => now(), 'reopened_by' => $actor->id, 'reopen_reason' => $reason,
            ]);
            $enquiry->update([
                'status' => EnquiryStatus::FOLLOW_UP, 'closed_at' => null, 'closed_by' => null,
                'reopen_count' => $enquiry->reopen_count + 1, 'updated_by' => $actor->id,
            ]);
            $enquiry->statusHistory()->create(['from_status' => $old, 'to_status' => EnquiryStatus::FOLLOW_UP->value, 'remarks' => "Reopened: {$reason}", 'changed_by' => $actor->id]);
            $enquiry->activities()->create([
                'activity_type' => 'STATUS', 'activity_at' => now(),
                'internal_remarks' => "Enquiry reopened from {$old}: {$reason}", 'is_system' => true, 'created_by' => $actor->id,
            ]);
        });

        $this->audit->log('enquiry.reopened', $enquiry, "{$enquiry->enquiry_number} reopened");

        return $enquiry->fresh();
    }
}
