<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'bulk_request_id',
        'subscriber_id',
        'channel',
        'message',
        'priority',
        'status',
        'attempts',
        'error_message',
        'provider_reference',
        'sent_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'priority' => NotificationPriority::class,
            'status' => NotificationStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function bulkRequest()
    {
        return $this->belongsTo(BulkRequest::class);
    }

    public function canBeProcessed(): bool
    {
        return $this->status === NotificationStatus::Queued;
    }
}
