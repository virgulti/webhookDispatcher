<?php

declare(strict_types=1);

namespace App\Infrastructure\Webhook\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebhookModel extends Model
{
    use SoftDeletes;

    protected $table = 'webhooks';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'url',
        'secret',
        'events',
        'is_active',
    ];

    protected $casts = [
        'events' => 'array',
        'is_active' => 'boolean',
    ];

    public function deliveryAttempts(): HasMany
    {
        return $this->hasMany(DeliveryAttemptModel::class, 'webhook_id');
    }
}
