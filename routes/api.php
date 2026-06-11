<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function () {
    Route::post('/webhooks', [WebhookController::class, 'store']);
    Route::get('/webhooks', [WebhookController::class, 'index']);
    Route::get('/webhooks/{id}', [WebhookController::class, 'show']);
    Route::put('/webhooks/{id}', [WebhookController::class, 'update']);
    Route::delete('/webhooks/{id}', [WebhookController::class, 'destroy']);
    Route::post('/webhooks/{id}/trigger', [WebhookController::class, 'trigger']);
    Route::get('/webhooks/{id}/deliveries', [DeliveryController::class, 'index']);
    Route::post('/deliveries/{id}/retry', [DeliveryController::class, 'retry']);
});
