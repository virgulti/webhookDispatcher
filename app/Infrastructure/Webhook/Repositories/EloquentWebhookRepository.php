<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook\Repositories;

use App\Domain\Webhook\Entities\Webhook;
use App\Domain\Webhook\Exceptions\WebhookNotFoundException;
use App\Domain\Webhook\Repositories\WebhookRepositoryInterface;
use App\Infrastructure\Webhook\Models\WebhookModel;
use DateTimeImmutable;

class EloquentWebhookRepository implements WebhookRepositoryInterface
{
    public function findById(string $id): ?Webhook
    {
        $model = WebhookModel::find($id);

        if (!$model) {
            return null;
        }

        return $this->mapToEntity($model);
    }

    public function findByIdOrFail(string $id): Webhook
    {
        $model = WebhookModel::find($id);

        if (!$model) {
            throw WebhookNotFoundException::withId($id);
        }

        return $this->mapToEntity($model);
    }

    public function findAll(): array
    {
        return WebhookModel::all()
            ->map(fn (WebhookModel $model) => $this->mapToEntity($model))
            ->toArray();
    }

    public function findActive(): array
    {
        return WebhookModel::where('is_active', true)->get()
            ->map(fn (WebhookModel $model) => $this->mapToEntity($model))
            ->toArray();
    }

    public function findByEventType(string $eventType): array
    {
        // SQLite-safe filter in PHP
        return WebhookModel::where('is_active', true)->get()
            ->filter(fn (WebhookModel $model) => 
                in_array($eventType, $model->events, true) || in_array('*', $model->events, true)
            )
            ->map(fn (WebhookModel $model) => $this->mapToEntity($model))
            ->values()
            ->toArray();
    }

    public function save(Webhook $webhook): Webhook
    {
        $model = WebhookModel::updateOrCreate(
            ['id' => $webhook->id],
            [
                'name' => $webhook->name,
                'url' => $webhook->url->value,
                'secret' => (string) $webhook->secret,
                'events' => $webhook->events,
                'is_active' => $webhook->isActive,
            ]
        );

        return $this->mapToEntity($model);
    }

    public function delete(string $id): void
    {
        $model = WebhookModel::find($id);

        if (!$model) {
            throw WebhookNotFoundException::withId($id);
        }

        $model->delete();
    }

    private function mapToEntity(WebhookModel $model): Webhook
    {
        return Webhook::reconstitute(
            id: $model->id,
            name: $model->name,
            url: $model->url,
            secret: $model->secret,
            events: $model->events,
            isActive: $model->is_active,
            createdAt: new DateTimeImmutable($model->created_at->toDateTimeString()),
        );
    }
}
