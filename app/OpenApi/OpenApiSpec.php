<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Notification Service API',
    description: 'Микросервис массовых SMS/Email уведомлений с приоритетами, статусами доставки и идемпотентностью.'
)]
#[OA\Server(url: L5_SWAGGER_CONST_HOST, description: 'API v1')]
#[OA\Tag(name: 'Notifications', description: 'Массовая рассылка')]
#[OA\Tag(name: 'Subscribers', description: 'История уведомлений подписчика')]
class OpenApiSpec
{
}
