<?php

declare(strict_types=1);

namespace App\Domain\Webhook\ValueObjects;

readonly class WebhookPayload
{
    private function __construct(
        public array $data
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function toJson(): string
    {
        return json_encode($this->data, JSON_THROW_ON_ERROR);
    }
}
