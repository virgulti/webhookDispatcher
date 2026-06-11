<?php

declare(strict_types=1);

namespace App\Application\Webhook\Commands;

readonly class TriggerWebhookCommand
{
    public function __construct(
        public string $webhookId,
        public string $eventType,
        public array  $payload,
    ) {}
}
