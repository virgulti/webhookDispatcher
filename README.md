# PHP Webhook Dispatcher

A production-ready webhook dispatcher built with Laravel, following Domain-Driven Design (DDD) principles. This service handles the reliable delivery of events to third-party endpoints with support for asynchronous processing, automatic retries with exponential backoff, and secure HMAC signatures.

## Features

- **Asynchronous Delivery**: Leverages Laravel Queues for non-blocking event distribution.
- **Reliable Retries**: Implements exponential backoff strategy (10s, 1m, 5m, 1h, 24h) to handle transient network issues.
- **Secure Signatures**: Protects outgoing requests with HMAC SHA-256 signatures, allowing receivers to verify authenticity.
- **Rate Limiting**: Built-in API throttling to protect the service from abuse.
- **Soft Deletes**: Webhooks can be deleted while preserving history for existing delivery attempts.
- **Comprehensive Testing**: Full test suite powered by Pest, covering unit and feature tests.
- **DDD Architecture**: Clean separation of concerns across Domain, Application, Infrastructure, and Http layers.

## Architecture

The project follows a Domain-Driven Design (DDD) approach to ensure maintainability and testability.

```
app/
├── Domain/                     ← Pure PHP logic, Aggregate Roots, Value Objects
│   └── Webhook/
│       ├── Entities/
│       ├── Events/
│       ├── Exceptions/
│       ├── Repositories/
│       └── ValueObjects/
├── Application/                ← Use case orchestration, Handlers, Commands, DTOs
│   └── Webhook/
│       ├── Commands/
│       ├── DTOs/
│       └── Handlers/
├── Infrastructure/             ← Database, Jobs, External service implementations
│   └── Webhook/
│       ├── Jobs/
│       ├── Models/
│       └── Repositories/
└── Http/                       ← Laravel-specific delivery (Controllers, Requests, Resources)
    ├── Controllers/Api/
    ├── Requests/
    └── Resources/
```

## API Reference

| Method | Path | Description |
|--------|------|-------------|
| `POST` | `/api/webhooks` | Create a new webhook subscription |
| `GET` | `/api/webhooks` | List all configured webhooks |
| `GET` | `/api/webhooks/{id}` | Get details of a specific webhook |
| `PUT` | `/api/webhooks/{id}` | Update an existing webhook |
| `DELETE` | `/api/webhooks/{id}` | Delete a webhook subscription |
| `POST` | `/api/webhooks/{id}/trigger` | Trigger a manual event for a webhook |
| `GET` | `/api/webhooks/{id}/deliveries` | List delivery attempts for a webhook |
| `POST` | `/api/deliveries/{id}/retry` | Manually retry a failed delivery attempt |

Full OpenAPI 3.1 specification: [`docs/openapi.yaml`](docs/openapi.yaml)

## Usage Examples

### Create Webhook
```bash
curl -X POST http://localhost/api/webhooks \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Order Service",
    "url": "https://your-app.com/webhooks/orders",
    "events": ["order.created", "order.updated"],
    "secret": "your-super-secret-key"
  }'
```

### Trigger Event
```bash
curl -X POST http://localhost/api/webhooks/{id}/trigger \
  -H "Content-Type: application/json" \
  -d '{
    "event_type": "order.created",
    "payload": {
      "order_id": "ORD-123",
      "amount": 99.99,
      "currency": "EUR"
    }
  }'
```

### List Deliveries
```bash
curl -G http://localhost/api/webhooks/{id}/deliveries
```

### Retry Delivery
```bash
curl -X POST http://localhost/api/deliveries/{id}/retry
```

## HMAC Verification

Every outgoing webhook request includes three security headers:
- `X-Webhook-Signature`: The HMAC SHA-256 signature (prefixed with `sha256=`).
- `X-Webhook-Event`: The name of the event being triggered.
- `X-Webhook-Timestamp`: Unix timestamp of the request.

### Receiver Example (PHP)
```php
public function handleWebhook(Request $request) {
    $signature = $request->header('X-Webhook-Signature');
    $secret = 'your-super-secret-key';
    $payload = $request->getContent();

    $expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);

    if (hash_equals($expected, $signature)) {
        // Authenticated request
    }
}
```

## Setup

### Local Installation
1. Clone the repository
2. Run `composer install`
3. Copy `.env.example` to `.env` and configure your database
4. Run `php artisan migrate`
5. Start the queue worker: `php artisan queue:work --queue=webhooks`

### Docker Alternative
1. `docker compose up -d`
2. `docker compose exec app php artisan migrate`

### Running Tests
```bash
php artisan test
```
