<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Models\BulkRequest;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Notification> */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        $bulk = BulkRequest::query()->create([
            'channel' => NotificationChannel::Sms,
            'message' => 'Test',
            'priority' => NotificationPriority::Normal,
            'recipient_ids' => ['user-1'],
        ]);

        return [
            'bulk_request_id' => $bulk->id,
            'subscriber_id' => 'user-1',
            'channel' => NotificationChannel::Sms,
            'message' => 'Test',
            'priority' => NotificationPriority::Normal,
            'status' => NotificationStatus::Queued,
        ];
    }
}
