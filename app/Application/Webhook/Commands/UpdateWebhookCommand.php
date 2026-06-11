<?php

declare(strict_types=1);

namespace App\Application\Webhook\Commands;

readonly class UpdateWebhookCommand
{
    public function __construct(
        public string $webhookId,
        public ?string $name = null,
        public ?string $url = null,
        public ?array $events = null,
        public ?bool $isActive = null,
    ) {}
}
