<?php

declare(strict_types=1);

namespace App\Domain\Webhook\ValueObjects;

readonly class WebhookSecret
{
    public string $value;

    public function __construct(?string $secret = null)
    {
        $this->value = $secret ?? bin2hex(random_bytes(32));
    }

    public function sign(string $payload): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $this->value);
    }

    public function verify(string $payload, string $signature): bool
    {
        return hash_equals($this->sign($payload), $signature);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
