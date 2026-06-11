<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAttemptModel extends Model
{
    protected $table = 'delivery_attempts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'webhook_id',
        'event_type',
        'payload',
        'status',
        'http_status',
        'response_body',
        'attempt_number',
        'next_retry_at',
        'delivered_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'next_retry_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function webhook(): BelongsTo
    {
        return $this->belongsTo(WebhookModel::class, 'webhook_id');
    }
}
