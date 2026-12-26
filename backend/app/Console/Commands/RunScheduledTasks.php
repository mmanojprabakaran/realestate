<?php

namespace App\Console\Commands;

use App\Enums\PropertyStatus;
use App\Enums\PublicationStatus;
use App\Models\Followup;
use App\Models\Property;
use App\Services\NotificationService;
use Illuminate\Console\Command;

/** Run every 5 minutes via cron: publishes scheduled properties & sends follow-up due/overdue alerts. */
class RunScheduledTasks extends Command
{
    protected $signature = 'realestate:tick';
    protected $description = 'Publish scheduled properties and send follow-up reminders & overdue escalations';

    public function handle(NotificationService $notifications): int
    {
        // 1. Publish scheduled properties whose publish_at has arrived.
        $published = Property::where('status', PropertyStatus::APPROVED->value)
            ->where('publication_status', PublicationStatus::SCHEDULED->value)
            ->where('publish_at', '<=', now())
            ->get();
        foreach ($published as $p) {
            $p->update(['publication_status' => PublicationStatus::PUBLISHED, 'published_at' => now()]);
            if ($p->seller) {
                $notifications->notify($p->seller, 'seller.property_published', ['property_code' => $p->property_code, 'title' => $p->title], 'property', $p->id);
            }
        }

        // 2. Follow-ups due within the next 15 minutes.
        $due = Followup::with(['enquiry', 'employee'])->pending()
            ->whereNull('due_reminder_sent_at')
            ->whereBetween('scheduled_at', [now()->subMinutes(5), now()->addMinutes(15)])
            ->get();
        foreach ($due as $f) {
            if ($f->employee) {
                $notifications->notify($f->employee, 'employee.followup_reminder', [
                    'enquiry_number' => $f->enquiry?->enquiry_number ?? '',
                    'buyer_name' => $f->enquiry?->buyer_name ?? '',
                    'time' => local_time($f->scheduled_at, 'h:i A'),
                ], 'followup', $f->id);
            }
            $f->update(['due_reminder_sent_at' => now()]);
        }

        // 3. Overdue follow-ups (more than 15 minutes past scheduled_at) — notify executive + manager.
        $overdue = Followup::with(['enquiry', 'employee.employeeProfile.manager'])->pending()
            ->whereNull('overdue_notified_at')
            ->where('scheduled_at', '<', now()->subMinutes(15))
            ->get();
        foreach ($overdue as $f) {
            if ($f->employee) {
                $notifications->notify($f->employee, 'employee.followup_overdue', [
                    'enquiry_number' => $f->enquiry?->enquiry_number ?? '',
                    'scheduled_at' => local_time($f->scheduled_at),
                ], 'followup', $f->id);
                if ($manager = $f->employee->employeeProfile?->manager) {
                    $notifications->notify($manager, 'manager.followup_overdue', [
                        'employee' => $f->employee->name,
                        'enquiry_number' => $f->enquiry?->enquiry_number ?? '',
                    ], 'followup', $f->id);
                }
            }
            $f->update(['overdue_notified_at' => now()]);
        }

        $this->info("Tick complete: published={$published->count()}, due={$due->count()}, overdue={$overdue->count()}");

        return self::SUCCESS;
    }
}
