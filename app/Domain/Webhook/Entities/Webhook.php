<?php

declare(strict_types=1);

namespace App\Domain\Webhook\Entities;

use App\Domain\Webhook\ValueObjects\DeliveryStatus;
use App\Domain\Webhook\ValueObjects\WebhookSecret;
use App\Domain\Webhook\ValueObjects\WebhookUrl;

/**
 * Webhook aggregate root.
 * Pure domain entity — no Laravel dependencies.
 */
class Webhook
{
    private function __construct(
        public readonly string        $id,
        public readonly string        $name,
        public readonly WebhookUrl    $url,
        public readonly WebhookSecret $secret,
        public readonly array         $events,
        public readonly bool          $isActive,
        public readonly \DateTimeImmutable $createdAt,
    ) {}

    public static function create(
        string $id,
        string $name,
        string $url,
        array  $events,
        ?string $secret = null,
    ): self {
        return new self(
            id:        $id,
            name:      $name,
            url:       new WebhookUrl($url),
            secret:    new WebhookSecret($secret),
            events:    $events,
            isActive:  true,
            createdAt: new \DateTimeImmutable(),
        );
    }

    public static function reconstitute(
        string $id,
        string $name,
        string $url,
        string $secret,
        array  $events,
        bool   $isActive,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self(
            id:        $id,
            name:      $name,
            url:       new WebhookUrl($url),
            secret:    new WebhookSecret($secret),
            events:    $events,
            isActive:  $isActive,
            createdAt: $createdAt,
        );
    }

    public function listensTo(string $eventType): bool
    {
        return in_array($eventType, $this->events, strict: true)
            || in_array('*', $this->events, strict: true);
    }

    public function signPayload(string $payload): string
    {
        return $this->secret->sign($payload);
    }

    public function deactivate(): self
    {
        return new self(
            id:        $this->id,
            name:      $this->name,
            url:       $this->url,
            secret:    $this->secret,
            events:    $this->events,
            isActive:  false,
            createdAt: $this->createdAt,
        );
    }

    public function update(?string $name, ?string $url, ?array $events, ?bool $isActive): self
    {
        return new self(
            id:        $this->id,
            name:      $name ?? $this->name,
            url:       $url ? new WebhookUrl($url) : $this->url,
            secret:    $this->secret,
            events:    $events ?? $this->events,
            isActive:  $isActive ?? $this->isActive,
            createdAt: $this->createdAt,
        );
    }

    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'url'        => $this->url->value,
            'events'     => $this->events,
            'is_active'  => $this->isActive,
            'created_at' => $this->createdAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
