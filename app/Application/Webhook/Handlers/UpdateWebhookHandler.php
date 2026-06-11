<?php

declare(strict_types=1);

namespace App\Application\Webhook\Handlers;

use App\Application\Webhook\Commands\UpdateWebhookCommand;
use App\Domain\Webhook\Entities\Webhook;
use App\Domain\Webhook\Repositories\WebhookRepositoryInterface;

readonly class UpdateWebhookHandler
{
    public function __construct(
        private WebhookRepositoryInterface $repository
    ) {}

    public function handle(UpdateWebhookCommand $command): Webhook
    {
        $webhook = $this->repository->findByIdOrFail($command->webhookId);

        $updatedWebhook = $webhook->update(
            name: $command->name,
            url: $command->url,
            events: $command->events,
            isActive: $command->isActive,
        );

        return $this->repository->save($updatedWebhook);
    }
}
