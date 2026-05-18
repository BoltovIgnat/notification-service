# Notification Service

Микросервис массовых уведомлений (SMS / Email) на **Laravel 11**, **PostgreSQL**, **RabbitMQ** и **Redis**.

## Возможности

- Массовая рассылка через `POST /api/v1/notifications/bulk`
- Приоритеты: `critical` (транзакционные) — очередь `notifications.critical`, `normal` (маркетинг) — `notifications.normal`
- Статусы: `queued` → `sent` → `delivered` / `dropped`
- История уведомлений подписчика: `GET /api/v1/subscribers/{id}/notifications`
- At-least-once доставка через RabbitMQ + retry в job
- Exactly-once на уровне бизнес-логики (идемпотентная обработка + уникальность `(bulk_request_id, subscriber_id)`)
- Дедупликация запросов через заголовок `Idempotency-Key` и Redis
- Mock-шлюзы SMS/Email (симуляция ошибок по шаблонам в `subscriber_id`)

## Быстрый старт

```bash
cd notification-service
docker compose up --build
```

После запуска:

| Сервис | URL |
|--------|-----|
| API | http://localhost:8080 |
| **Swagger UI** | **http://localhost:8080/api/documentation** |
| OpenAPI JSON | http://localhost:8080/docs/api-docs.json |
| RabbitMQ Management | http://localhost:15672 (guest/guest) |
| PostgreSQL | localhost:5432 |

Миграции выполняются автоматически при старте `app` и `worker`.

## Примеры запросов

### Массовая рассылка (критичная)

```bash
curl -X POST http://localhost:8080/api/v1/notifications/bulk \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: req-001" \
  -d '{
    "channel": "sms",
    "message": "Код доступа: 4821",
    "recipient_ids": ["+79001234567", "+79007654321"],
    "priority": "critical"
  }'
```

### Маркетинговая рассылка

```bash
curl -X POST http://localhost:8080/api/v1/notifications/bulk \
  -H "Content-Type: application/json" \
  -d '{
    "channel": "email",
    "message": "Скидка 20% только сегодня",
    "recipient_ids": ["user@example.com"],
    "priority": "normal"
  }'
```

### История подписчика

```bash
curl http://localhost:8080/api/v1/subscribers/+79001234567/notifications
```

Фильтр по статусу: `?status=delivered`

## Тестирование

```bash
docker compose exec app composer install
docker compose exec app php artisan test
```

Интеграционные тесты (`tests/Feature/NotificationFlowTest.php`) проверяют цепочку: API → очередь → обработчик → mock-провайдер → статус в БД.

## Документация API

**Swagger UI** (интерактивная документация и «Try it out»):

http://localhost:8080/api/documentation

Спецификация генерируется из PHP-аннотаций (`app/OpenApi/`, контроллеры):

```bash
docker compose exec app php artisan l5-swagger:generate
```

Статический OpenAPI (дублирует контракт): [openapi.yaml](./openapi.yaml)

## Архитектура

```
API → NotificationDispatchService → PostgreSQL (queued)
                                 → RabbitMQ (critical | normal)
Worker → SendNotificationJob → NotificationSenderService → SmsGateway / EmailGateway
                            → PostgreSQL (sent | delivered | dropped)
Idempotency-Key → Redis + unique(bulk_requests.idempotency_key)
```

## Симуляция ошибок в mock-шлюзах

| Шаблон в `subscriber_id` | Поведение |
|--------------------------|-----------|
| содержит `invalid` | `dropped` (невалидный адрес) |
| содержит `unavailable` | временная ошибка шлюза (retry) |

## Стек

- PHP 8.3, Laravel 11
- PostgreSQL 16
- RabbitMQ 3
- Redis 7
