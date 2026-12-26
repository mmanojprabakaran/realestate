<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Creates in-app notification history rows. Push (FCM) and email delivery are attached
 * to the same rows by the notification delivery jobs.
 */
class NotificationService
{
    public function __construct(private readonly FirebasePushService $push)
    {
    }

    /**
     * @param  iterable<User>|User  $recipients
     * @param  array<string, scalar|null>  $values  Template placeholder values.
     * @return Collection<int, AppNotification>
     */
    public function notify(
        iterable|User $recipients,
        string $event,
        array $values = [],
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $fallbackTitle = null,
        ?string $fallbackBody = null,
    ): Collection {
        $recipients = $recipients instanceof User ? collect([$recipients]) : collect($recipients);
        $template = NotificationTemplate::where('event', $event)->where('channel', 'IN_APP')->where('is_active', true)->first();

        $title = $template ? $template->render('title', $values) : ($fallbackTitle ?? $event);
        $body = $template ? $template->render('body', $values) : $fallbackBody;

        return $recipients
            ->unique('id')
            ->map(function (User $user) use ($event, $title, $body, $entityType, $entityId) {
                $notification = AppNotification::create([
                    'user_id' => $user->id,
                    'event' => $event,
                    'title' => $title,
                    'body' => $body,
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'data' => array_filter(['entity_type' => $entityType, 'entity_id' => $entityId, 'event' => $event]),
                ]);
                $this->push->sendForNotification($notification);

                return $notification;
            })
            ->values();
    }

    /** Notify every active staff user holding one of the given permissions. */
    public function notifyStaffWithPermission(
        string|array $permissions,
        string $event,
        array $values = [],
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $fallbackTitle = null,
        ?string $fallbackBody = null,
    ): Collection {
        $users = User::staff()->active()->withPermission(...(array) $permissions)->get();

        return $this->notify($users, $event, $values, $entityType, $entityId, $fallbackTitle, $fallbackBody);
    }
}
