<?php

declare(strict_types=1);

namespace App\Application\Webhook\Handlers;

use App\Application\Webhook\Commands\CreateWebhookCommand;
use App\Domain\Webhook\Entities\Webhook;
use App\Domain\Webhook\Repositories\WebhookRepositoryInterface;
use Illuminate\Support\Str;

class CreateWebhookHandler
{
    public function __construct(
        private readonly WebhookRepositoryInterface $repository,
    ) {}

    public function handle(CreateWebhookCommand $command): Webhook
    {
        $webhook = Webhook::create(
            id:     Str::ulid()->toBase32(),
            name:   $command->name,
            url:    $command->url,
            events: $command->events,
            secret: $command->secret,
        );

        return $this->repository->save($webhook);
    }
}
