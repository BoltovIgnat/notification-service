<?php

namespace App\Http\Controllers\Api;

use App\Enums\NotificationChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkNotificationRequest;
use App\Services\NotificationDispatchService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class BulkNotificationController extends Controller
{
    public function __construct(
        private readonly NotificationDispatchService $dispatchService,
    ) {}

    #[OA\Post(
        path: '/notifications/bulk',
        operationId: 'createBulkNotifications',
        description: 'Запускает массовую отправку SMS или Email. Критичные сообщения (`critical`) попадают в приоритетную очередь.',
        summary: 'Массовая рассылка уведомлений',
        tags: ['Notifications'],
        parameters: [
            new OA\Parameter(
                name: 'Idempotency-Key',
                in: 'header',
                required: false,
                description: 'Ключ дедупликации повторных запросов (Redis + БД)',
                schema: new OA\Schema(type: 'string', example: 'req-2024-001')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/BulkNotificationRequest')
        ),
        responses: [
            new OA\Response(
                response: 202,
                description: 'Рассылка принята в обработку',
                content: new OA\JsonContent(ref: '#/components/schemas/BulkNotificationResponse')
            ),
            new OA\Response(
                response: 422,
                description: 'Ошибка валидации',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
        ]
    )]
    public function store(BulkNotificationRequest $request): JsonResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key');

        $result = $this->dispatchService->dispatchBulk(
            channel: NotificationChannel::from($request->validated('channel')),
            message: $request->validated('message'),
            recipientIds: $request->validated('recipient_ids'),
            priority: $request->priority(),
            idempotencyKey: $idempotencyKey,
        );

        return response()->json($result, 202);
    }
}
