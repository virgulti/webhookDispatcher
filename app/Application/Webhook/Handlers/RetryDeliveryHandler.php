<?php

declare(strict_types=1);

namespace App\Application\Webhook\Handlers;

use App\Application\Webhook\Commands\RetryDeliveryCommand;
use App\Application\Webhook\DTOs\DeliveryAttemptDTO;
use App\Domain\Webhook\ValueObjects\DeliveryStatus;
use App\Infrastructure\Webhook\Jobs\DeliverWebhookJob;
use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use DomainException;

readonly class RetryDeliveryHandler
{
    public function handle(RetryDeliveryCommand $command): DeliveryAttemptDTO
    {
        $model = DeliveryAttemptModel::findOrFail($command->deliveryAttemptId);

        $status = DeliveryStatus::from($model->status);

        if (! $status->canRetry()) {
            throw new DomainException('Delivery attempt cannot be retried.');
        }

        $model->update([
            'status' => DeliveryStatus::Pending->value,
            'attempt_number' => $model->attempt_number + 1,
        ]);

        DeliverWebhookJob::dispatch(
            $model->webhook_id,
            $model->id,
            $model->event_type,
            $model->payload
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
