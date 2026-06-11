<?php

declare(strict_types=1);

namespace App\Application\Webhook\Handlers;

use App\Application\Webhook\Commands\TriggerWebhookCommand;
use App\Application\Webhook\DTOs\DeliveryAttemptDTO;
use App\Domain\Webhook\Repositories\WebhookRepositoryInterface;
use App\Infrastructure\Webhook\Jobs\DeliverWebhookJob;
use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use Illuminate\Support\Str;

readonly class TriggerWebhookHandler
{
    public function __construct(
        private WebhookRepositoryInterface $repository
    ) {}

    public function handle(TriggerWebhookCommand $command): DeliveryAttemptDTO
    {
        $webhook = $this->repository->findByIdOrFail($command->webhookId);

        $attemptId = Str::ulid()->toBase32();

        $model = DeliveryAttemptModel::create([
            'id' => $attemptId,
            'webhook_id' => $webhook->id,
            'event_type' => $command->eventType,
            'payload' => $command->payload,
            'status' => 'pending',
            'attempt_number' => 1,
        ]);

        DeliverWebhookJob::dispatch(
            $webhook->id,
            $attemptId,
            $command->eventType,
            $command->payload
        );

        return new DeliveryAttemptDTO(
            id: $model->id,
            webhookId: $model->webhook_id,
            eventType: $model->event_type,
            status: $model->status,
            httpStatus: $model->http_status,
            attemptNumber: $model->attempt_number,
            createdAt: $model->created_at->toIso8601String(),
        );
    }
}
