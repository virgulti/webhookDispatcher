<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook\Jobs;

use App\Domain\Webhook\Repositories\WebhookRepositoryInterface;
use App\Domain\Webhook\ValueObjects\DeliveryStatus;
use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $maxExceptions = 3;

    public int $timeout = 30;

    public function __construct(
        private readonly string $webhookId,
        private readonly string $deliveryAttemptId,
        private readonly string $eventType,
        private readonly array $payload,
    ) {
        $this->onQueue('webhooks');
    }

    /** Exponential backoff: 10s, 1m, 5m, 1h, 24h */
    public function backoff(): array
    {
        return [10, 60, 300, 3600, 86400];
    }

    public function handle(WebhookRepositoryInterface $repository): void
    {
        $webhook = $repository->findById($this->webhookId);
        $attempt = DeliveryAttemptModel::findOrFail($this->deliveryAttemptId);

        if (! $webhook || ! $webhook->isActive) {
            $attempt->update(['status' => DeliveryStatus::Failed->value]);

            return;
        }

        $body = json_encode($this->payload, JSON_THROW_ON_ERROR);
        $timestamp = now()->unix();
        $signature = $webhook->signPayload($body);

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Webhook-Event' => $this->eventType,
                    'X-Webhook-Timestamp' => (string) $timestamp,
                    'X-Webhook-Signature' => $signature,
                ])
                ->post($webhook->url->value, $this->payload);

            $status = $response->successful()
                ? DeliveryStatus::Success
                : DeliveryStatus::Failed;

            $attempt->update([
                'status' => $status->value,
                'http_status' => $response->status(),
                'response_body' => substr($response->body(), 0, 1000),
                'delivered_at' => $response->successful() ? now() : null,
            ]);

        } catch (\Throwable $e) {
            Log::error('Webhook delivery failed', [
                'webhook_id' => $this->webhookId,
                'attempt_id' => $this->deliveryAttemptId,
                'error' => $e->getMessage(),
            ]);

            $attempt->update(['status' => DeliveryStatus::Retrying->value]);

            // The queue will re-run this job; count the upcoming execution.
            if ($this->attempts() < $this->tries) {
                $attempt->increment('attempt_number');
            }

            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        DeliveryAttemptModel::where('id', $this->deliveryAttemptId)
            ->update(['status' => DeliveryStatus::Failed->value]);
    }
}
