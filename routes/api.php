<?php

use App\Http\Controllers\Commerce\PaymentWebhookController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::get('/v1/health', HealthController::class)
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
    ->name('api.health');

Route::post('/v1/webhooks/payments', [PaymentWebhookController::class, 'handle'])
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
    ->middleware('throttle:120,1')
    ->name('api.webhooks.payments');

require __DIR__.'/catalogue-api.php';
