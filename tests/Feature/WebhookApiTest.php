<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a webhook and returns 201', function () {
    $response = $this->postJson('/api/webhooks', [
        'name'   => 'My Webhook',
        'url'    => 'https://example.com/hook',
        'events' => ['order.created', 'order.updated'],
    ]);

    $response
        ->assertStatus(201)
        ->assertJsonStructure([
            'data' => ['id', 'name', 'url', 'events', 'is_active', 'created_at'],
        ])
        ->assertJsonPath('data.name', 'My Webhook')
        ->assertJsonPath('data.is_active', true);

    $this->assertDatabaseHas('webhooks', ['name' => 'My Webhook']);
});

it('rejects invalid url', function () {
    $this->postJson('/api/webhooks', [
        'name'   => 'Bad Webhook',
        'url'    => 'not-a-url',
        'events' => ['order.created'],
    ])->assertStatus(422)->assertJsonValidationErrors(['url']);
});

it('rejects empty events array', function () {
    $this->postJson('/api/webhooks', [
        'name'   => 'No Events',
        'url'    => 'https://example.com/hook',
        'events' => [],
    ])->assertStatus(422)->assertJsonValidationErrors(['events']);
});

it('returns a list of webhooks', function () {
    $this->postJson('/api/webhooks', [
        'name' => 'Hook 1', 'url' => 'https://a.com', 'events' => ['x'],
    ]);
    $this->postJson('/api/webhooks', [
        'name' => 'Hook 2', 'url' => 'https://b.com', 'events' => ['y'],
    ]);

    $this->getJson('/api/webhooks')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('returns a single webhook', function () {
    $created = $this->postJson('/api/webhooks', [
        'name' => 'Single', 'url' => 'https://single.com', 'events' => ['z'],
    ])->json('data');

    $this->getJson("/api/webhooks/{$created['id']}")
        ->assertOk()
        ->assertJsonPath('data.id', $created['id']);
});

it('deletes a webhook', function () {
    $created = $this->postJson('/api/webhooks', [
        'name' => 'To Delete', 'url' => 'https://delete.me', 'events' => ['x'],
    ])->json('data');

    $this->deleteJson("/api/webhooks/{$created['id']}")->assertStatus(204);
    $this->getJson("/api/webhooks/{$created['id']}")->assertStatus(404);
});

it('queues delivery when webhook is triggered', function () {
    \Illuminate\Support\Facades\Queue::fake();

    $created = $this->postJson('/api/webhooks', [
        'name' => 'Trigger Test', 'url' => 'https://example.com', 'events' => ['order.created'],
    ])->json('data');

    $this->postJson("/api/webhooks/{$created['id']}/trigger", [
        'event_type' => 'order.created',
        'payload'    => ['order_id' => 123, 'total' => 99.99],
    ])->assertOk()->assertJsonStructure(['message', 'attempt_id']);

    \Illuminate\Support\Facades\Queue::assertPushed(
        \App\Infrastructure\Webhook\Jobs\DeliverWebhookJob::class
    );
});
