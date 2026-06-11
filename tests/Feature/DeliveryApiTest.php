<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Infrastructure\Webhook\Jobs\DeliverWebhookJob;
use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use App\Infrastructure\Webhook\Models\WebhookModel;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

it('updates a webhook and returns 200', function () {
    $webhook = WebhookModel::create([
        'id' => Str::ulid()->toString(),
        'name' => 'Old Name',
        'url' => 'https://old.com',
        'secret' => '12345678901234567890',
        'events' => ['old.event'],
        'is_active' => true,
    ]);

    $response = $this->putJson("/api/webhooks/{$webhook->id}", [
        'name' => 'New Name',
        'events' => ['new.event'],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.name', 'New Name')
        ->assertJsonPath('data.events', ['new.event']);

    $this->assertDatabaseHas('webhooks', [
        'id' => $webhook->id,
        'name' => 'New Name',
    ]);
});

it('rejects update with invalid url', function () {
    $webhook = WebhookModel::create([
        'id' => Str::ulid()->toString(),
        'name' => 'Test',
        'url' => 'https://test.com',
        'secret' => '12345678901234567890',
        'events' => ['test.event'],
    ]);

    $this->putJson("/api/webhooks/{$webhook->id}", [
        'url' => 'not-a-url',
    ])->assertStatus(422)->assertJsonValidationErrors(['url']);
});

it('returns 404 for updating non-existent webhook', function () {
    $this->putJson('/api/webhooks/non-existent-id', [
        'name' => 'New Name',
    ])->assertStatus(404);
});

it('returns delivery attempts for a webhook', function () {
    Queue::fake();

    $webhook = WebhookModel::create([
        'id' => Str::ulid()->toString(),
        'name' => 'Delivery Test',
        'url' => 'https://example.com',
        'secret' => '12345678901234567890',
        'events' => ['test.event'],
    ]);

    // Trigger twice
    $this->postJson("/api/webhooks/{$webhook->id}/trigger", [
        'event_type' => 'test.event',
        'payload' => ['foo' => 'bar'],
    ]);
    $this->postJson("/api/webhooks/{$webhook->id}/trigger", [
        'event_type' => 'test.event',
        'payload' => ['baz' => 'qux'],
    ]);

    $response = $this->getJson("/api/webhooks/{$webhook->id}/deliveries");

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'webhook_id',
                    'event_type',
                    'status',
                    'http_status',
                    'attempt_number',
                    'created_at',
                ],
            ],
        ]);
});

it('returns 404 for deliveries of non-existent webhook', function () {
    $this->getJson('/api/webhooks/non-existent-id/deliveries')->assertStatus(404);
});

it('retries a failed delivery attempt', function () {
    Queue::fake();

    $webhook = WebhookModel::create([
        'id' => Str::ulid()->toString(),
        'name' => 'Retry Test',
        'url' => 'https://example.com',
        'secret' => '12345678901234567890',
        'events' => ['test.event'],
    ]);

    $attempt = DeliveryAttemptModel::create([
        'id' => Str::uuid()->toString(),
        'webhook_id' => $webhook->id,
        'event_type' => 'test.event',
        'payload' => ['foo' => 'bar'],
        'status' => 'failed',
        'attempt_number' => 1,
    ]);

    $this->postJson("/api/deliveries/{$attempt->id}/retry")
        ->assertOk()
        ->assertJsonPath('message', 'Retry initiated.');

    Queue::assertPushed(DeliverWebhookJob::class);

    $this->assertDatabaseHas('delivery_attempts', [
        'id' => $attempt->id,
        'status' => 'pending',
    ]);
});

it('rejects retry for a successful attempt', function () {
    $webhook = WebhookModel::create([
        'id' => Str::ulid()->toString(),
        'name' => 'Retry Test',
        'url' => 'https://example.com',
        'secret' => '12345678901234567890',
        'events' => ['test.event'],
    ]);

    $attempt = DeliveryAttemptModel::create([
        'id' => Str::uuid()->toString(),
        'webhook_id' => $webhook->id,
        'event_type' => 'test.event',
        'payload' => ['foo' => 'bar'],
        'status' => 'success',
        'attempt_number' => 1,
    ]);

    $this->postJson("/api/deliveries/{$attempt->id}/retry")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Delivery attempt cannot be retried.');
});

it('returns 404 for retrying non-existent attempt', function () {
    $this->postJson('/api/deliveries/non-existent-id/retry')->assertStatus(404);
});
