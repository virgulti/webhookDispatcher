<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Webhook\DTOs\DeliveryAttemptDTO;
use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof DeliveryAttemptDTO) {
            return [
                'id'             => $this->resource->id,
                'webhook_id'     => $this->resource->webhookId,
                'event_type'     => $this->resource->eventType,
                'status'         => $this->resource->status,
                'http_status'    => $this->resource->httpStatus,
                'attempt_number' => $this->resource->attemptNumber,
                'created_at'     => $this->resource->createdAt,
            ];
        }

        return [
            'id'             => $this->id,
            'webhook_id'     => $this->webhook_id,
            'event_type'     => $this->event_type,
            'status'         => $this->status,
            'http_status'    => $this->http_status,
            'attempt_number' => $this->attempt_number,
            'created_at'     => $this->created_at->toIso8601String(),
        ];
    }
}
