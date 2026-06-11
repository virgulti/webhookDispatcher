<?php

declare(strict_types=1);

namespace App\Application\Webhook\DTOs;

readonly class CreateWebhookDTO
{
    public function __construct(
        public string  $name,
        public string  $url,
        public array   $events,
        public ?string $secret = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name:   $data['name'],
            url:    $data['url'],
            events: $data['events'],
            secret: $data['secret'] ?? null,
        );
    }
}
