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
- **Web Dashboard**: Read-only Blade page to monitor registered webhooks and recent delivery attempts at a glance.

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

## Dashboard

A minimal read-only dashboard is available at:

```
http://php-webhook-dispatcher.test/dashboard
```

It shows:
- All registered webhooks, with total/success/failed/pending delivery counts per webhook.
- The 25 most recent trigger attempts, with status, HTTP status code, attempt number, and relative time.

![Webhook dashboard screenshot](docs/images/dashboard.png)

Implementation: `App\Http\Controllers\DashboardController` renders `resources/views/dashboard.blade.php`, querying `WebhookModel` and `DeliveryAttemptModel` directly (no separate API call).

> **No authentication.** This route has no auth middleware — it's intended for local/demo use only and must not be exposed publicly as-is.

If you edit `dashboard.blade.php` and the Tailwind classes don't show up, rebuild the frontend assets:
```bash
npm run build
```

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
> **Note:** `secret` must be at least 16 characters long, or the request will be rejected with a validation error.

<details>
<summary>PowerShell (Invoke-RestMethod)</summary>

```powershell
$body = @{
    name   = "Order Service"
    url    = "https://your-app.com/webhooks/orders"
    events = @("order.created", "order.updated")
    secret = "your-super-secret-key"
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost/api/webhooks" -Method Post -ContentType "application/json" -Body $body
```
</details>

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

<details>
<summary>PowerShell (Invoke-RestMethod)</summary>

```powershell
$body = @{
    event_type = "order.created"
    payload    = @{
        order_id = "ORD-123"
        amount   = 99.99
        currency = "EUR"
    }
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost/api/webhooks/{id}/trigger" -Method Post -ContentType "application/json" -Body $body
```
</details>

### List Deliveries
```bash
curl -G http://localhost/api/webhooks/{id}/deliveries
```

<details>
<summary>PowerShell (Invoke-RestMethod)</summary>

```powershell
Invoke-RestMethod -Uri "http://localhost/api/webhooks/{id}/deliveries" -Method Get
```
</details>

### Retry Delivery
```bash
curl -X POST http://localhost/api/deliveries/{id}/retry
```

<details>
<summary>PowerShell (Invoke-RestMethod)</summary>

```powershell
Invoke-RestMethod -Uri "http://localhost/api/deliveries/{id}/retry" -Method Post
```
</details>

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

## End-to-End Test

A quick way to verify the full pipeline (API → queue → HTTP delivery) is working: register a webhook pointing at [webhook.site](https://webhook.site) (or any URL that echoes requests), trigger an event, then check the delivery result.

1. Start the queue worker in a separate terminal (skip if it's already running):
   ```bash
   php artisan queue:work --queue=webhooks
   ```

2. Create a webhook using a unique [webhook.site](https://webhook.site) URL as the target, remembering the `secret` must be **at least 16 characters**:
   ```bash
   curl -X POST http://php-webhook-dispatcher.test/api/webhooks \
     -H "Content-Type: application/json" \
     -d '{
       "name": "Test Webhook",
       "url": "https://webhook.site/your-unique-id",
       "events": ["order.created"],
       "secret": "test-secret-123456"
     }'
   ```
   Note the returned webhook `id`.

3. Trigger the event:
   ```bash
   curl -X POST http://php-webhook-dispatcher.test/api/webhooks/{id}/trigger \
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
   This returns an `attempt_id` and queues the delivery job.

4. After a couple of seconds, check the delivery status:
   ```bash
   curl http://php-webhook-dispatcher.test/api/webhooks/{id}/deliveries
   ```
   A successful run reports `"status": "success"` and `"http_status": 200`. You can also inspect the received request (including the `X-Webhook-Signature`, `X-Webhook-Event`, and `X-Webhook-Timestamp` headers) on the webhook.site page.

### Windows / PowerShell

`curl` is aliased to `Invoke-WebRequest` in PowerShell, which doesn't understand the `-X`/`-H`/`-d` flags used above. You have two options:

- **Use the real curl binary** by calling `curl.exe` explicitly. Since PowerShell passes single-quoted strings to native executables as-is, any `"` inside the JSON body must be escaped with `\"`, otherwise the argument gets mis-split and curl may misinterpret `[`/`]` in the body as URL globbing syntax (`bad range in URL`):
  ```powershell
  curl.exe -X POST http://php-webhook-dispatcher.test/api/webhooks -H "Content-Type: application/json" -d '{\"name\": \"Test Webhook\",\"url\": \"https://webhook.site/your-unique-id\",\"events\": [\"order.created\"],\"secret\": \"test-secret-123456\"}'
  ```

- **Use `Invoke-RestMethod`** (recommended) — no shell-quoting pitfalls, since the body is built as a PowerShell object:
  ```powershell
  $body = @{
      name   = "Test Webhook"
      url    = "https://webhook.site/your-unique-id"
      events = @("order.created")
      secret = "test-secret-123456"
  } | ConvertTo-Json
  Invoke-RestMethod -Uri "http://php-webhook-dispatcher.test/api/webhooks" -Method Post -ContentType "application/json" -Body $body

  $webhookId = "{id from the previous response}"
  $triggerBody = @{
      event_type = "order.created"
      payload    = @{ order_id = "ORD-123"; amount = 99.99; currency = "EUR" }
  } | ConvertTo-Json
  Invoke-RestMethod -Uri "http://php-webhook-dispatcher.test/api/webhooks/$webhookId/trigger" -Method Post -ContentType "application/json" -Body $triggerBody

  Invoke-RestMethod -Uri "http://php-webhook-dispatcher.test/api/webhooks/$webhookId/deliveries" -Method Get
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
