<?php

namespace App\Enums;

enum NotificationPriority: string
{
    case Critical = 'critical';
    case Normal = 'normal';

    public function queueName(): string
    {
        return match ($this) {
            self::Critical => env('RABBITMQ_QUEUE_CRITICAL', 'notifications.critical'),
            self::Normal => env('RABBITMQ_QUEUE', 'notifications.normal'),
        };
    }
}
