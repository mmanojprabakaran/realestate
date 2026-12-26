<?php

namespace App\Services;

use App\Enums\EnquiryStatus;
use App\Enums\SiteVisitStatus;
use App\Exceptions\BusinessException;
use App\Models\Enquiry;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SiteVisitService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {
    }

    public function schedule(Enquiry $enquiry, User $actor, array $data): SiteVisit
    {
        $propertyId = (int) ($data['property_id'] ?? $enquiry->property_id);
        if (! $propertyId) {
            throw new BusinessException('Please select a property for the site visit.', 422);
        }
        $employeeId = (int) ($data['employee_id'] ?? $enquiry->assigned_to ?? $actor->id);
        $scheduled = to_utc($data['scheduled_at']);

        $visit = DB::transaction(function () use ($enquiry, $actor, $data, $propertyId, $employeeId, $scheduled) {
            $visit = $enquiry->siteVisits()->create([
                'visit_code' => 'TMP-'.uniqid(),
                'buyer_id' => $enquiry->buyer_id,
                'property_id' => $propertyId,
                'employee_id' => $employeeId,
                'scheduled_at' => $scheduled,
                'meeting_location' => $data['meeting_location'] ?? null,
                'status' => SiteVisitStatus::SCHEDULED,
                'employee_remarks' => $data['employee_remarks'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $visit->update(['visit_code' => config('realestate.codes.site_visit_prefix', 'SV-').(1000 + $visit->id)]);

            if (! $enquiry->status->isTerminal()) {
                $old = $enquiry->status->value;
                $enquiry->update(['status' => EnquiryStatus::SITE_VISIT_SCHEDULED, 'updated_by' => $actor->id]);
                if ($old !== EnquiryStatus::SITE_VISIT_SCHEDULED->value) {
                    $enquiry->statusHistory()->create(['from_status' => $old, 'to_status' => EnquiryStatus::SITE_VISIT_SCHEDULED->value, 'remarks' => "Site visit {$visit->visit_code} scheduled", 'changed_by' => $actor->id]);
                }
            }

            $enquiry->activities()->create([
                'activity_type' => 'SITE_VISIT', 'activity_at' => now(),
                'internal_remarks' => "Site visit {$visit->visit_code} scheduled for ".local_time($scheduled).'.',
                'is_system' => true, 'created_by' => $actor->id,
            ]);

            return $visit;
        });

        $this->audit->log('site_visit.scheduled', $visit, "Site visit {$visit->visit_code} scheduled");
        if ($employee = User::find($employeeId)) {
            $this->notifications->notify($employee, 'employee.site_visit_scheduled', [
                'visit_code' => $visit->visit_code,
                'property_code' => $visit->property?->property_code ?? '',
                'scheduled_at' => local_time($scheduled),
            ], 'site_visit', $visit->id);
        }

        return $visit->fresh(['property', 'buyer', 'employee']);
    }

    public function complete(SiteVisit $visit, User $actor, array $data): SiteVisit
    {
        if ($visit->status !== SiteVisitStatus::SCHEDULED) {
            throw new BusinessException('Only scheduled site visits can be completed.', 422);
        }

        DB::transaction(function () use ($visit, $actor, $data) {
            $visit->update([
                'status' => SiteVisitStatus::COMPLETED,
                'customer_feedback' => $data['customer_feedback'] ?? null,
                'employee_remarks' => $data['employee_remarks'] ?? $visit->employee_remarks,
                'next_action' => $data['next_action'] ?? null,
                'next_followup_at' => ! empty($data['next_followup_at']) ? to_utc($data['next_followup_at']) : null,
                'completed_at' => now(),
                'updated_by' => $actor->id,
            ]);

            if (! $visit->enquiry->status->isTerminal()) {
                $old = $visit->enquiry->status->value;
                $visit->enquiry->update(['status' => EnquiryStatus::SITE_VISIT_COMPLETED, 'last_contacted_at' => now(), 'updated_by' => $actor->id]);
                if ($old !== EnquiryStatus::SITE_VISIT_COMPLETED->value) {
                    $visit->enquiry->statusHistory()->create(['from_status' => $old, 'to_status' => EnquiryStatus::SITE_VISIT_COMPLETED->value, 'remarks' => "Site visit {$visit->visit_code} completed", 'changed_by' => $actor->id]);
                }
            }

            $visit->enquiry->activities()->create([
                'activity_type' => 'SITE_VISIT', 'activity_at' => now(),
                'customer_feedback' => $data['customer_feedback'] ?? null,
                'internal_remarks' => "Site visit {$visit->visit_code} completed. ".($data['employee_remarks'] ?? ''),
                'created_by' => $actor->id,
            ]);
        });

        $this->audit->log('site_visit.completed', $visit, "Site visit {$visit->visit_code} completed");

        return $visit->fresh();
    }

    public function cancel(SiteVisit $visit, User $actor, string $reason): SiteVisit
    {
        if ($visit->status !== SiteVisitStatus::SCHEDULED) {
            throw new BusinessException('Only scheduled site visits can be cancelled.', 422);
        }
        $visit->update(['status' => SiteVisitStatus::CANCELLED, 'cancel_reason' => $reason, 'updated_by' => $actor->id]);
        $this->audit->log('site_visit.cancelled', $visit, "Site visit {$visit->visit_code} cancelled");

        return $visit->fresh();
    }
}
