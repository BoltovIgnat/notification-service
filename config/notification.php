<?php

return [
    'max_attempts' => (int) env('NOTIFICATION_MAX_ATTEMPTS', 5),
    'retry_delay_seconds' => (int) env('NOTIFICATION_RETRY_DELAY_SECONDS', 30),
    'idempotency_ttl_seconds' => (int) env('IDEMPOTENCY_TTL_SECONDS', 86400),
];
