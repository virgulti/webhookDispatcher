<?php

declare(strict_types=1);

namespace App\Domain\Webhook\ValueObjects;

use App\Domain\Webhook\Exceptions\InvalidWebhookUrlException;

readonly class WebhookUrl
{
    public string $value;

    public function __construct(string $url)
    {
        $url = trim($url);

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw InvalidWebhookUrlException::invalidFormat($url);
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (! in_array($scheme, ['http', 'https'], strict: true)) {
            throw InvalidWebhookUrlException::mustBeHttp($url);
        }

        $this->value = $url;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
