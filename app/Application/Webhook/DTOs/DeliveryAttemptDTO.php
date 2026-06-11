<?php

declare(strict_types=1);

namespace App\Application\Webhook\DTOs;

readonly class DeliveryAttemptDTO
{
    public function __construct(
        public string $id,
        public string $webhookId,
        public string $eventType,
        public string $status,
        public ?int $httpStatus,
        public int $attemptNumber,
        public string $createdAt,
    ) {}
}
