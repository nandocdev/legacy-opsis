<?php

declare(strict_types=1);

use App\Modules\NotificationModule\Http\Controllers\WebexWebhookController;
use Illuminate\Support\Facades\Route;

// NTF-019: Webhook entrante de Webex. Ruta pública sin grupo web (sin sesión ni CSRF),
// con throttle. La autenticación es el secreto compartido + refetch vía API.
Route::post('/webhooks/webex', WebexWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('notifications.webex.webhook');
