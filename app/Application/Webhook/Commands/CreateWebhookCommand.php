<?php

declare(strict_types=1);

namespace App\Application\Webhook\Commands;

readonly class CreateWebhookCommand
{
    public function __construct(
        public string  $name,
        public string  $url,
        public array   $events,
        public ?string $secret = null,
    ) {}
}
