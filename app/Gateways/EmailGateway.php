<?php

namespace App\Gateways;

use App\Contracts\NotificationGatewayInterface;
use App\Enums\NotificationChannel;
use App\Models\Notification;
use Illuminate\Support\Str;

class EmailGateway implements NotificationGatewayInterface
{
    public function supports(NotificationChannel $channel): bool
    {
        return $channel === NotificationChannel::Email;
    }

    public function send(Notification $notification): array
    {
        if (str_contains($notification->subscriber_id, 'invalid')) {
            return [
                'reference' => null,
                'delivered' => false,
                'error' => 'Invalid email address',
            ];
        }

        if (str_contains($notification->subscriber_id, 'unavailable')) {
            throw new \RuntimeException('Email gateway temporarily unavailable');
        }

        return [
            'reference' => 'email_'.Str::uuid()->toString(),
            'delivered' => true,
            'error' => null,
        ];
    }
}
