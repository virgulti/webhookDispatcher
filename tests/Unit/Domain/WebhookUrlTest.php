<?php

declare(strict_types=1);

use App\Domain\Webhook\Exceptions\InvalidWebhookUrlException;
use App\Domain\Webhook\ValueObjects\WebhookUrl;

it('accepts a valid https url', function () {
    $url = new WebhookUrl('https://example.com/hook');
    expect($url->value)->toBe('https://example.com/hook');
});

it('accepts a valid http url', function () {
    $url = new WebhookUrl('http://localhost:8080/hook');
    expect($url->value)->toBe('http://localhost:8080/hook');
});

it('rejects an invalid url', function () {
    expect(fn () => new WebhookUrl('not-a-url'))
        ->toThrow(InvalidWebhookUrlException::class);
});

it('rejects ftp scheme', function () {
    expect(fn () => new WebhookUrl('ftp://example.com/file'))
        ->toThrow(InvalidWebhookUrlException::class);
});

it('two urls with same value are equal', function () {
    $a = new WebhookUrl('https://example.com');
    $b = new WebhookUrl('https://example.com');
    expect($a->equals($b))->toBeTrue();
});

it('casts to string', function () {
    $url = new WebhookUrl('https://example.com');
    expect((string) $url)->toBe('https://example.com');
});
