<?php

namespace App\Services;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Throwable;

class NotificationSenderService
{
    public function __construct(
        private readonly GatewayResolver $gatewayResolver,
    ) {}

    public function process(string $notificationId): void
    {
        DB::transaction(function () use ($notificationId) {
            $notification = Notification::query()
                ->lockForUpdate()
                ->findOrFail($notificationId);

            if (! $notification->canBeProcessed()) {
                return;
            }

            $notification->increment('attempts');

            $maxAttempts = (int) config('notification.max_attempts', 5);

            try {
                $gateway = $this->gatewayResolver->resolve($notification->channel);
                $result = $gateway->send($notification);

                $notification->provider_reference = $result['reference'];
                $notification->sent_at = now();
                $notification->status = NotificationStatus::Sent;

                if ($result['delivered']) {
                    $notification->status = NotificationStatus::Delivered;
                    $notification->delivered_at = now();
                } else {
                    $notification->status = NotificationStatus::Dropped;
                    $notification->error_message = $result['error'];
                }
            } catch (Throwable $e) {
                if ($notification->attempts >= $maxAttempts) {
                    $notification->status = NotificationStatus::Dropped;
                    $notification->error_message = $e->getMessage();
                } else {
                    throw $e;
                }
            }

            $notification->save();
        });
    }
}
