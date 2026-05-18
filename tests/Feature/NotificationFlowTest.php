<?php

namespace Tests\Feature;

use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\BulkRequest;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::fake();
    }

    public function test_bulk_sms_is_processed_to_delivered(): void
    {
        $response = $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'message' => 'Your access code is 1234',
            'recipient_ids' => ['user-1001'],
            'priority' => 'critical',
        ]);

        $response->assertAccepted()
            ->assertJsonStructure(['bulk_request_id', 'notifications']);

        $notification = Notification::query()->first();
        $this->assertNotNull($notification);
        $this->assertSame(NotificationStatus::Delivered, $notification->status);
        $this->assertNotNull($notification->provider_reference);
        $this->assertStringStartsWith('sms_', $notification->provider_reference);
    }

    public function test_invalid_recipient_is_dropped(): void
    {
        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'email',
            'message' => 'Hello',
            'recipient_ids' => ['invalid-user@example.com'],
        ])->assertAccepted();

        $notification = Notification::query()->first();
        $this->assertSame(NotificationStatus::Dropped, $notification->status);
        $this->assertSame('Invalid email address', $notification->error_message);
    }

    public function test_idempotency_prevents_duplicate_notifications(): void
    {
        $payload = [
            'channel' => 'sms',
            'message' => 'Promo',
            'recipient_ids' => ['user-2001'],
            'priority' => 'normal',
        ];

        $first = $this->postJson('/api/v1/notifications/bulk', $payload, [
            'Idempotency-Key' => 'idem-abc-001',
        ])->assertAccepted()->json();

        $second = $this->postJson('/api/v1/notifications/bulk', $payload, [
            'Idempotency-Key' => 'idem-abc-001',
        ])->assertAccepted()->json();

        $this->assertSame($first['bulk_request_id'], $second['bulk_request_id']);
        $this->assertSame(1, Notification::query()->count());
        $this->assertSame(1, BulkRequest::query()->count());
    }

    public function test_critical_notifications_use_critical_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'message' => 'Urgent route change',
            'recipient_ids' => ['user-3001'],
            'priority' => 'critical',
        ])->assertAccepted();

        Queue::assertPushedOn('notifications.critical', SendNotificationJob::class);
    }

    public function test_marketing_notifications_use_normal_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'email',
            'message' => 'Summer sale',
            'recipient_ids' => ['user-4001@mail.test'],
            'priority' => 'normal',
        ])->assertAccepted();

        Queue::assertPushedOn('notifications.normal', SendNotificationJob::class);
    }

    public function test_subscriber_notification_history(): void
    {
        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'message' => 'Ping',
            'recipient_ids' => ['subscriber-42', 'subscriber-99'],
        ]);

        $response = $this->getJson('/api/v1/subscribers/subscriber-42/notifications');

        $response->assertOk()
            ->assertJsonPath('subscriber_id', 'subscriber-42')
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.status', NotificationStatus::Delivered->value);
    }

    public function test_temporary_gateway_failure_increments_attempts_and_keeps_queued(): void
    {
        $notification = Notification::factory()->create([
            'subscriber_id' => 'unavailable-user',
            'status' => NotificationStatus::Queued,
        ]);

        $job = new SendNotificationJob($notification->id);

        try {
            $job->handle(app(\App\Services\NotificationSenderService::class));
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException) {
            // retry expected
        }

        $notification->refresh();
        $this->assertSame(1, $notification->attempts);
        $this->assertSame(NotificationStatus::Queued, $notification->status);
    }

    public function test_exactly_once_processing_skips_already_handled_notification(): void
    {
        $notification = Notification::factory()->create([
            'status' => NotificationStatus::Delivered,
            'subscriber_id' => 'user-5001',
        ]);

        app(\App\Services\NotificationSenderService::class)->process($notification->id);

        $notification->refresh();
        $this->assertSame(NotificationStatus::Delivered, $notification->status);
        $this->assertSame(0, $notification->attempts);
    }
}
