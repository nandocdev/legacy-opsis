<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'webex' => [
        'bot_token' => env('WEBEX_BOT_TOKEN'),
        'room_id' => env('WEBEX_ROOM_ID'),
        // Secreto compartido que Webex devuelve en cada webhook (fail-closed:
        // sin esto configurado el endpoint rechaza todo).
        'webhook_secret' => env('WEBEX_WEBHOOK_SECRET'),
    ],

    'releases' => [
        // Token secreto compartido con GitHub Actions para registrar borradores
        // de novedades (fail-closed: vacío = endpoint denegado).
        'webhook_secret' => env('RELEASES_WEBHOOK_SECRET'),
    ],

    'uccx' => [
        'url_base' => env('UCCX_URL_BASE'),
        'username' => env('UCCX_USERNAME'),
        'password' => env('UCCX_PASSWORD'),
        'timeout' => (int) env('UCCX_TIMEOUT', 15),
        'batch_timeout' => (int) env('UCCX_BATCH_TIMEOUT', 45),
        'verify_ssl' => (bool) env('UCCX_VERIFY_SSL', false),
        'max_retries' => (int) env('UCCX_MAX_RETRIES', 2),
        'circuit_breaker_threshold' => (int) env('UCCX_CIRCUIT_BREAKER_THRESHOLD', 5),
        'circuit_breaker_reset_seconds' => (int) env('UCCX_CIRCUIT_BREAKER_RESET_SECONDS', 60),
    ],

];
