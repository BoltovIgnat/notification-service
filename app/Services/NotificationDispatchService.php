<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\BulkRequest;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class NotificationDispatchService
{
    public function __construct(
        private readonly IdempotencyService $idempotency,
    ) {}

    /**
     * @param  list<string>  $recipientIds
     * @return array{bulk_request_id: string, notifications: list<array{id: string, subscriber_id: string, status: string}>}
     */
    public function dispatchBulk(
        NotificationChannel $channel,
        string $message,
        array $recipientIds,
        NotificationPriority $priority,
        ?string $idempotencyKey = null,
    ): array {
        if ($idempotencyKey !== null) {
            $cached = $this->idempotency->findCachedResponse($idempotencyKey);
            if ($cached !== null) {
                return $cached;
            }

            $existing = $this->idempotency->findExistingBulkRequest($idempotencyKey);
            if ($existing !== null) {
                return $this->formatBulkResponse($existing);
            }
        }

        $bulkRequest = DB::transaction(function () use ($channel, $message, $recipientIds, $priority, $idempotencyKey) {
            $bulkRequest = BulkRequest::query()->create([
                'idempotency_key' => $idempotencyKey,
                'channel' => $channel,
                'message' => $message,
                'priority' => $priority,
                'recipient_ids' => $recipientIds,
            ]);

            foreach ($recipientIds as $subscriberId) {
                $notification = Notification::query()->create([
                    'bulk_request_id' => $bulkRequest->id,
                    'subscriber_id' => $subscriberId,
                    'channel' => $channel,
                    'message' => $message,
                    'priority' => $priority,
                    'status' => NotificationStatus::Queued,
                ]);

                SendNotificationJob::dispatch($notification->id)
                    ->onQueue($priority->queueName());
            }

            return $bulkRequest->load('notifications');
        });

        $response = $this->formatBulkResponse($bulkRequest);

        if ($idempotencyKey !== null) {
            $this->idempotency->cacheResponse($idempotencyKey, $response);
        }

        return $response;
    }

    public function formatBulkResponse(BulkRequest $bulkRequest): array
    {
        return [
            'bulk_request_id' => $bulkRequest->id,
            'notifications' => $bulkRequest->notifications->map(fn (Notification $n) => [
                'id' => $n->id,
                'subscriber_id' => $n->subscriber_id,
                'status' => $n->status->value,
            ])->values()->all(),
        ];
    }
}
