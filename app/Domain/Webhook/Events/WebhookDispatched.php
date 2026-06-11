<?php

declare(strict_types=1);

namespace App\Domain\Webhook\Events;

use DateTimeImmutable;

readonly class WebhookDispatched
{
    public function __construct(
        public string $webhookId,
        public string $eventType,
        public array $payload,
        public DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {}
}
