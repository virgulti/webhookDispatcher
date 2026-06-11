<?php

declare(strict_types=1);

namespace App\Domain\Webhook\ValueObjects;

enum DeliveryStatus: string
{
    case Pending  = 'pending';
    case Success  = 'success';
    case Failed   = 'failed';
    case Retrying = 'retrying';

    public function isTerminal(): bool
    {
        return $this === self::Success || $this === self::Failed;
    }

    public function canRetry(): bool
    {
        return $this === self::Failed || $this === self::Retrying;
    }

    public function label(): string
    {
        return match($this) {
            self::Pending  => 'Pending delivery',
            self::Success  => 'Delivered successfully',
            self::Failed   => 'Delivery failed',
            self::Retrying => 'Retrying delivery',
        };
    }
}
