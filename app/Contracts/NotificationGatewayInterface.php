<?php

namespace App\Contracts;

use App\Enums\NotificationChannel;
use App\Models\Notification;

interface NotificationGatewayInterface
{
    public function supports(NotificationChannel $channel): bool;

    /**
     * @return array{reference: string, delivered: bool, error: ?string}
     */
    public function send(Notification $notification): array;
}
