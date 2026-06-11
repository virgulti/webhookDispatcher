<?php

declare(strict_types=1);

namespace App\Domain\Webhook\Exceptions;

class InvalidWebhookUrlException extends \DomainException
{
    public static function invalidFormat(string $url): self
    {
        return new self("The URL [{$url}] is not a valid URL.");
    }

    public static function mustBeHttp(string $url): self
    {
        return new self("The URL [{$url}] must use http or https scheme.");
    }
}
