<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| NotificationModule — configuración base (NTF-004)
|--------------------------------------------------------------------------
|
| Parámetros propios del módulo. Webex conserva su única fuente de verdad
| en config/services.php ('services.webex'); aquí solo se habilita o no
| el canal. La cola dedicada 'notifications' usa la conexión por defecto
| de Laravel salvo que se indique otra (sin imponer Redis).
|
*/

return [

    'enabled' => (bool) env('NOTIFICATIONS_ENABLED', true),

    'queue' => [
        // null = conexión por defecto de Laravel (config/queue.php 'default').
        'connection' => env('NOTIFICATIONS_QUEUE_CONNECTION'),
        'name' => env('NOTIFICATIONS_QUEUE', 'notifications'),
    ],

    'channels' => [
        'webex' => [
            'enabled' => (bool) env('NOTIFICATIONS_WEBEX_ENABLED', true),
        ],
    ],

    'delivery' => [        // Intentos máximos de entrega por (destinatario, canal). Un intento = una
        // ejecución del Job; los reintentos los reencola el dispatcher (NTF-011).
        'max_attempts' => (int) env('NOTIFICATIONS_DELIVERY_MAX_ATTEMPTS', 5),
        // Backoff exponencial entre reintentos: base * 2^(attempts-1), con tope.
        'backoff_base_seconds' => (int) env('NOTIFICATIONS_DELIVERY_BACKOFF_BASE', 60),
        'backoff_max_seconds' => (int) env('NOTIFICATIONS_DELIVERY_BACKOFF_MAX', 3600),
        // Tiempo tras el cual un `sending` sin actualizar se considera abandonado
        // y el dispatcher lo devuelve a `pending`.
        'processing_timeout_seconds' => (int) env('NOTIFICATIONS_PROCESSING_TIMEOUT', 900),
        // Timeout HTTP del adaptador Webex y timeout del Job (job > http).
        'http_timeout_seconds' => (int) env('NOTIFICATIONS_HTTP_TIMEOUT', 15),
        'job_timeout_seconds' => (int) env('NOTIFICATIONS_JOB_TIMEOUT', 120),
    ],

    'linking' => [
        // Vigencia del código de vinculación e intentos máximos por desafío.
        'code_ttl_seconds' => (int) env('NOTIFICATIONS_LINK_CODE_TTL', 600),
        'max_attempts' => (int) env('NOTIFICATIONS_LINK_MAX_ATTEMPTS', 5),
        // Tope de códigos no coincidentes por remitente/hora (anti-abuso).
        'max_unmatched_per_hour' => (int) env('NOTIFICATIONS_LINK_MAX_UNMATCHED_PER_HOUR', 20),
        // Tamaño máximo aceptado del payload del webhook.
        'webhook_max_bytes' => (int) env('NOTIFICATIONS_WEBHOOK_MAX_BYTES', 65536),
    ],

];
