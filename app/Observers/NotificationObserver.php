<?php

namespace App\Observers;

use App\Models\Notification;
use App\Services\ExpoPushService;

class NotificationObserver
{
    public function __construct(
        private readonly ExpoPushService $expoPushService
    ) {}

    /**
     * Automatically push mobile lock-screen notifications when a Notification row is created.
     */
    public function created(Notification $notification): void
    {
        try {
            $this->expoPushService->sendToUser(
                $notification->user_id,
                'Jom Jaga Johor',
                $notification->message,
                [
                    'notification_id' => $notification->id,
                    'complaint_id' => $notification->complaint_id,
                ]
            );
        } catch (\Throwable) {
            // Non-blocking: in-app notification is already stored in DB
        }
    }
}
