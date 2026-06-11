<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Webhook\Entities\Webhook;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookResource extends JsonResource
{
    public function __construct(private readonly Webhook $webhook) {}

    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->webhook->id,
            'name'       => $this->webhook->name,
            'url'        => $this->webhook->url->value,
            'events'     => $this->webhook->events,
            'is_active'  => $this->webhook->isActive,
            'created_at' => $this->webhook->createdAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
