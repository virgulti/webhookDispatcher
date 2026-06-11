<?php

declare(strict_types=1);

namespace App\Domain\Webhook\Repositories;

use App\Domain\Webhook\Entities\Webhook;

interface WebhookRepositoryInterface
{
    public function findById(string $id): ?Webhook;

    public function findByIdOrFail(string $id): Webhook;

    /** @return Webhook[] */
    public function findAll(): array;

    /** @return Webhook[] */
    public function findActive(): array;

    /** @return Webhook[] */
    public function findByEventType(string $eventType): array;

    public function save(Webhook $webhook): Webhook;

    public function delete(string $id): void;
}
