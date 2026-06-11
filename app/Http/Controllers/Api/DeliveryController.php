<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Webhook\Commands\RetryDeliveryCommand;
use App\Application\Webhook\Handlers\RetryDeliveryHandler;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryAttemptResource;
use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use App\Infrastructure\Webhook\Models\WebhookModel;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeliveryController extends Controller
{
    public function index(string $webhookId): AnonymousResourceCollection
    {
        WebhookModel::findOrFail($webhookId);

        $attempts = DeliveryAttemptModel::where('webhook_id', $webhookId)
            ->latest()
            ->limit(50)
            ->get();

        return DeliveryAttemptResource::collection($attempts);
    }

    public function retry(string $deliveryId, RetryDeliveryHandler $handler): JsonResponse
    {
        try {
            $dto = $handler->handle(new RetryDeliveryCommand($deliveryId));

            return response()->json([
                'message' => 'Retry initiated.',
                'attempt_id' => $dto->id,
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
