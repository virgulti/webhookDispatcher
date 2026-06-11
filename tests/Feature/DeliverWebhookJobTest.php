<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Webhook\Repositories\WebhookRepositoryInterface;
use App\Infrastructure\Webhook\Jobs\DeliverWebhookJob;
use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use App\Infrastructure\Webhook\Models\WebhookModel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

it('successfully delivers a webhook and updates status', function () {
    Http::fake();

    $webhookData = [
        'name' => 'Job Test',
        'url' => 'https://endpoint.com/webhook',
        'events' => ['order.created'],
        'secret' => '12345678901234567890',
    ];

    $webhook = $this->postJson('/api/webhooks', $webhookData)->json('data');

    $attempt = DeliveryAttemptModel::create([
        'id' => Str::uuid()->toString(),
        'webhook_id' => $webhook['id'],
        'event_type' => 'order.created',
        'payload' => ['id' => 1],
        'status' => 'pending',
        'attempt_number' => 0,
    ]);

    $job = new DeliverWebhookJob(
        webhookId: $webhook['id'],
        deliveryAttemptId: $attempt->id,
        eventType: 'order.created',
        payload: ['id' => 1]
    );

    $job->handle(app(WebhookRepositoryInterface::class));

    Http::assertSent(function ($request) {
        return $request->url() === 'https://endpoint.com/webhook'
            && $request->hasHeader('X-Webhook-Signature')
            && str_starts_with($request->header('X-Webhook-Signature')[0], 'sha256=')
            && $request->header('X-Webhook-Event')[0] === 'order.created'
            && $request->hasHeader('X-Webhook-Timestamp');
    });

    $this->assertDatabaseHas('delivery_attempts', [
        'id' => $attempt->id,
        'status' => 'success',
        'http_status' => 200,
    ]);

    $this->assertNotNull(DeliveryAttemptModel::find($attempt->id)->delivered_at);
});

it('marks attempt as failed when endpoint returns 500', function () {
    Http::fake([
        '*' => Http::response('Error', 500),
    ]);

    $webhook = WebhookModel::create([
        'id' => Str::ulid()->toString(),
        'name' => 'Fail Test',
        'url' => 'https://fail.com',
        'secret' => '12345678901234567890',
        'events' => ['test'],
        'is_active' => true,
    ]);

    $attempt = DeliveryAttemptModel::create([
        'id' => Str::uuid()->toString(),
        'webhook_id' => $webhook->id,
        'event_type' => 'test',
        'payload' => [],
        'status' => 'pending',
        'attempt_number' => 0,
    ]);

    $job = new DeliverWebhookJob($webhook->id, $attempt->id, 'test', []);
    $job->handle(app(WebhookRepositoryInterface::class));

    $this->assertDatabaseHas('delivery_attempts', [
        'id' => $attempt->id,
        'status' => 'failed',
        'http_status' => 500,
    ]);
});

it('fails delivery if webhook is inactive', function () {
    Http::fake();

    $webhook = WebhookModel::create([
        'id' => Str::ulid()->toString(),
        'name' => 'Inactive',
        'url' => 'https://inactive.com',
        'secret' => '12345678901234567890',
        'events' => ['test'],
        'is_active' => false,
    ]);

    $attempt = DeliveryAttemptModel::create([
        'id' => Str::uuid()->toString(),
        'webhook_id' => $webhook->id,
        'event_type' => 'test',
        'payload' => [],
        'status' => 'pending',
        'attempt_number' => 0,
    ]);

    $job = new DeliverWebhookJob($webhook->id, $attempt->id, 'test', []);
    $job->handle(app(WebhookRepositoryInterface::class));

    Http::assertNothingSent();

    $this->assertDatabaseHas('delivery_attempts', [
        'id' => $attempt->id,
        'status' => 'failed',
    ]);
});
