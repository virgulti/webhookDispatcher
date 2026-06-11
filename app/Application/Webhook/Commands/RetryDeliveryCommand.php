<?php

declare(strict_types=1);

namespace App\Application\Webhook\Commands;

readonly class RetryDeliveryCommand
{
    public function __construct(
        public string $deliveryAttemptId,
    ) {}
}
