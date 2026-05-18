<?php

namespace App\Jobs;

use App\Services\NotificationSenderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $backoff;

    public function __construct(
        public readonly string $notificationId,
    ) {
        $this->tries = (int) config('notification.max_attempts', 5);
        $this->backoff = (int) config('notification.retry_delay_seconds', 30);
    }

    public function handle(NotificationSenderService $sender): void
    {
        $sender->process($this->notificationId);
    }
}
