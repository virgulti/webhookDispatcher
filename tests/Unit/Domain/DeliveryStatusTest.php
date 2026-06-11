<?php

declare(strict_types=1);

use App\Domain\Webhook\ValueObjects\DeliveryStatus;

it('isTerminal() is true for Success and Failed', function () {
    expect(DeliveryStatus::Success->isTerminal())->toBeTrue();
    expect(DeliveryStatus::Failed->isTerminal())->toBeTrue();
});

it('isTerminal() is false for Pending and Retrying', function () {
    expect(DeliveryStatus::Pending->isTerminal())->toBeFalse();
    expect(DeliveryStatus::Retrying->isTerminal())->toBeFalse();
});

it('canRetry() is true for Failed and Retrying', function () {
    expect(DeliveryStatus::Failed->canRetry())->toBeTrue();
    expect(DeliveryStatus::Retrying->canRetry())->toBeTrue();
});

it('canRetry() is false for Pending and Success', function () {
    expect(DeliveryStatus::Pending->canRetry())->toBeFalse();
    expect(DeliveryStatus::Success->canRetry())->toBeFalse();
});

it('label() returns the exact strings defined in the enum for each case', function () {
    expect(DeliveryStatus::Pending->label())->toBe('Pending delivery');
    expect(DeliveryStatus::Success->label())->toBe('Delivered successfully');
    expect(DeliveryStatus::Failed->label())->toBe('Delivery failed');
    expect(DeliveryStatus::Retrying->label())->toBe('Retrying delivery');
});

it('DeliveryStatus::from(\'pending\') returns the Pending case', function () {
    expect(DeliveryStatus::from('pending'))->toBe(DeliveryStatus::Pending);
});
