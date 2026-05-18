<?php

namespace App\Gateways;

use App\Contracts\NotificationGatewayInterface;
use App\Enums\NotificationChannel;
use App\Models\Notification;
use Illuminate\Support\Str;

class SmsGateway implements NotificationGatewayInterface
{
    public function supports(NotificationChannel $channel): bool
    {
        return $channel === NotificationChannel::Sms;
    }

    public function send(Notification $notification): array
    {
        if (str_contains($notification->subscriber_id, 'invalid')) {
            return [
                'reference' => null,
                'delivered' => false,
                'error' => 'Invalid phone number',
            ];
        }

        if (str_contains($notification->subscriber_id, 'unavailable')) {
            throw new \RuntimeException('SMS gateway temporarily unavailable');
        }

        return [
            'reference' => 'sms_'.Str::uuid()->toString(),
            'delivered' => true,
            'error' => null,
        ];
    }
}
