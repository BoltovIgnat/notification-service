<?php

namespace App\Services;

use App\Models\BulkRequest;
use Illuminate\Support\Facades\Redis;

class IdempotencyService
{
    private const CACHE_PREFIX = 'idempotency:';

    public function findCachedResponse(?string $key): ?array
    {
        if ($key === null || $key === '') {
            return null;
        }

        $cached = Redis::get(self::CACHE_PREFIX.$key);
        if ($cached === null) {
            return null;
        }

        return json_decode($cached, true, 512, JSON_THROW_ON_ERROR);
    }

    public function cacheResponse(string $key, array $payload): void
    {
        $ttl = (int) config('notification.idempotency_ttl_seconds', 86400);

        Redis::setex(
            self::CACHE_PREFIX.$key,
            $ttl,
            json_encode($payload, JSON_THROW_ON_ERROR)
        );
    }

    public function findExistingBulkRequest(?string $key): ?BulkRequest
    {
        if ($key === null || $key === '') {
            return null;
        }

        return BulkRequest::query()
            ->where('idempotency_key', $key)
            ->with('notifications')
            ->first();
    }
}
