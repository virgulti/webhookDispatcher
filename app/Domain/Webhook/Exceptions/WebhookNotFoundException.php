<?php

declare(strict_types=1);

namespace App\Domain\Webhook\Exceptions;

use DomainException;

class WebhookNotFoundException extends DomainException
{
    public static function withId(string $id): self
    {
        return new self("Webhook with ID '{$id}' not found.");
    }
}
