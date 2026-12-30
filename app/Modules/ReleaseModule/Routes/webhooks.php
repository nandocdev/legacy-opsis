<?php

declare(strict_types=1);

use App\Modules\ReleaseModule\Http\Controllers\ReleaseWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook entrante de GitHub Actions. Ruta pública sin grupo web (sin sesión ni CSRF),
// protegida con Bearer/header secreto (fail-closed) y throttle.
Route::post('/webhooks/releases', ReleaseWebhookController::class)
    ->middleware('throttle:30,1')
    ->name('releases.webhook');
