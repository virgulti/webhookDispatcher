<?php

declare(strict_types=1);

use App\Domain\Webhook\Entities\Webhook;
use App\Domain\Webhook\ValueObjects\WebhookSecret;

it('Webhook::create() builds an active webhook and auto-generates a secret when null is passed', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['order.created'],
    );

    expect($webhook->isActive)->toBeTrue();
    expect($webhook->secret->value)->not->toBeNull();
});

it('listensTo() returns true for a subscribed event and false for others', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['order.created'],
    );

    expect($webhook->listensTo('order.created'))->toBeTrue();
    expect($webhook->listensTo('order.updated'))->toBeFalse();
});

it('listensTo() returns true for any event when events contains \'*\'', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['*'],
    );

    expect($webhook->listensTo('order.created'))->toBeTrue();
    expect($webhook->listensTo('order.updated'))->toBeTrue();
});

it('signPayload() returns the same as the secret\'s sign() for the same payload', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['order.created'],
    );

    $payload = 'test payload';
    expect($webhook->signPayload($payload))->toBe($webhook->secret->sign($payload));
});

it('deactivate() returns a NEW instance with isActive false while the original stays active', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['order.created'],
    );

    $deactivated = $webhook->deactivate();
    expect($deactivated->isActive)->toBeFalse();
    expect($webhook->isActive)->toBeTrue();
});

it('update() with all nulls keeps every field unchanged', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['order.created'],
    );

    $updated = $webhook->update(null, null, null, null);
    expect($updated->id)->toBe($webhook->id);
    expect($updated->name)->toBe($webhook->name);
    expect($updated->url->value)->toBe($webhook->url->value);
    expect($updated->events)->toBe($webhook->events);
    expect($updated->isActive)->toBe($webhook->isActive);
});

it('update() with a new name and events returns a new instance with those changed and url unchanged', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['order.created'],
    );

    $updated = $webhook->update('New Test', null, ['order.updated'], null);
    expect($updated->name)->toBe('New Test');
    expect($updated->events)->toBe(['order.updated']);
    expect($updated->url->value)->toBe($webhook->url->value);
});

it('toArray() contains keys id, name, url, events, is_active, created_at', function () {
    $webhook = Webhook::create(
        id: '01HXZGRM8B7NQV2K4JW0C73H2G',
        name: 'Test',
        url: 'https://example.com/hook',
        events: ['order.created'],
    );

    $array = $webhook->toArray();
    expect($array)->toHaveKeys(['id', 'name', 'url', 'events', 'is_active', 'created_at']);
});
