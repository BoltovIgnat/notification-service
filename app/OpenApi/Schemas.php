<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'NotificationChannel',
    type: 'string',
    enum: ['sms', 'email']
)]
#[OA\Schema(
    schema: 'NotificationPriority',
    type: 'string',
    enum: ['critical', 'normal'],
    description: 'critical — транзакционные (очередь с высоким приоритетом), normal — маркетинг'
)]
#[OA\Schema(
    schema: 'NotificationStatus',
    type: 'string',
    enum: ['queued', 'sent', 'delivered', 'dropped']
)]
#[OA\Schema(
    schema: 'BulkNotificationRequest',
    required: ['channel', 'message', 'recipient_ids'],
    properties: [
        new OA\Property(property: 'channel', ref: '#/components/schemas/NotificationChannel'),
        new OA\Property(property: 'message', type: 'string', maxLength: 5000, example: 'Код доступа: 4821'),
        new OA\Property(
            property: 'recipient_ids',
            type: 'array',
            items: new OA\Items(type: 'string'),
            example: ['+79001234567', 'user@example.com']
        ),
        new OA\Property(property: 'priority', ref: '#/components/schemas/NotificationPriority', default: 'normal'),
    ]
)]
#[OA\Schema(
    schema: 'BulkNotificationResponse',
    properties: [
        new OA\Property(property: 'bulk_request_id', type: 'string', format: 'uuid'),
        new OA\Property(
            property: 'notifications',
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                    new OA\Property(property: 'subscriber_id', type: 'string'),
                    new OA\Property(property: 'status', ref: '#/components/schemas/NotificationStatus'),
                ],
                type: 'object'
            )
        ),
    ]
)]
#[OA\Schema(
    schema: 'SubscriberNotificationsResponse',
    properties: [
        new OA\Property(property: 'subscriber_id', type: 'string'),
        new OA\Property(
            property: 'notifications',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/SubscriberNotificationItem')
        ),
    ]
)]
#[OA\Schema(
    schema: 'SubscriberNotificationItem',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'channel', ref: '#/components/schemas/NotificationChannel'),
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'priority', ref: '#/components/schemas/NotificationPriority'),
        new OA\Property(property: 'status', ref: '#/components/schemas/NotificationStatus'),
        new OA\Property(property: 'attempts', type: 'integer'),
        new OA\Property(property: 'error_message', type: 'string', nullable: true),
        new OA\Property(property: 'provider_reference', type: 'string', nullable: true),
        new OA\Property(property: 'sent_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'delivered_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'ValidationError',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(
            type: 'array',
            items: new OA\Items(type: 'string')
        )),
    ]
)]
class Schemas
{
}
