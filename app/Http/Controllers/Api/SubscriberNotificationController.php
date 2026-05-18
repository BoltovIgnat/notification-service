<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SubscriberNotificationController extends Controller
{
    #[OA\Get(
        path: '/subscribers/{subscriberId}/notifications',
        operationId: 'listSubscriberNotifications',
        description: 'Возвращает историю и текущие статусы всех уведомлений подписчика.',
        summary: 'История уведомлений подписчика',
        tags: ['Subscribers'],
        parameters: [
            new OA\Parameter(
                name: 'subscriberId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', example: '+79001234567')
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                required: false,
                description: 'Фильтр по статусу',
                schema: new OA\Schema(ref: '#/components/schemas/NotificationStatus')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список уведомлений',
                content: new OA\JsonContent(ref: '#/components/schemas/SubscriberNotificationsResponse')
            ),
        ]
    )]
    public function index(Request $request, string $subscriberId): JsonResponse
    {
        $notifications = Notification::query()
            ->where('subscriber_id', $subscriberId)
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'channel' => $n->channel->value,
                'message' => $n->message,
                'priority' => $n->priority->value,
                'status' => $n->status->value,
                'attempts' => $n->attempts,
                'error_message' => $n->error_message,
                'provider_reference' => $n->provider_reference,
                'sent_at' => $n->sent_at?->toIso8601String(),
                'delivered_at' => $n->delivered_at?->toIso8601String(),
                'created_at' => $n->created_at->toIso8601String(),
                'updated_at' => $n->updated_at->toIso8601String(),
            ]);

        return response()->json([
            'subscriber_id' => $subscriberId,
            'notifications' => $notifications,
        ]);
    }
}
