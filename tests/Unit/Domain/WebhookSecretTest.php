<?php

declare(strict_types=1);

use App\Domain\Webhook\ValueObjects\WebhookSecret;

it('generates a random 64-char hex secret when null is provided', function () {
    $secret = new WebhookSecret(null);
    expect(strlen($secret->value))->toBe(64);
    expect(preg_match('/^[0-9a-f]{64}$/', $secret->value))->toBeTrue();
});

it('keeps the provided secret value', function () {
    $secretValue = 'my-secret-value';
    $secret = new WebhookSecret($secretValue);
    expect($secret->value)->toBe($secretValue);
});

it('sign() returns a string starting with \'sha256=\' and equal to \'sha256=\' . hash_hmac(\'sha256\', payload, secret)', function () {
    $payload = 'test-payload';
    $secret = new WebhookSecret('my-secret-value');
    $signature = $secret->sign($payload);
    expect($signature)->toBe('sha256=' . hash_hmac('sha256', $payload, $secret->value));
});

it('verify() returns true for a signature produced by sign() on the same payload', function () {
    $payload = 'test-payload';
    $secret = new WebhookSecret('my-secret-value');
    $signature = $secret->sign($payload);
    expect($secret->verify($payload, $signature))->toBeTrue();
});

it('verify() returns false when the payload was tampered', function () {
    $payload = 'test-payload';
    $tamperedPayload = 'tampered-payload';
    $secret = new WebhookSecret('my-secret-value');
    $signature = $secret->sign($payload);
    expect($secret->verify($tamperedPayload, $signature))->toBeFalse();
});

it('(string) cast returns the secret value', function () {
    $secretValue = 'my-secret-value';
    $secret = new WebhookSecret($secretValue);
    expect((string) $secret)->toBe($secretValue);
});
