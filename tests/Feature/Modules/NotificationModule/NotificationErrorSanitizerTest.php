<?php

declare(strict_types=1);

use App\Modules\NotificationModule\Services\NotificationErrorSanitizer;

it('redacta tokens, secretos y cabeceras authorization', function () {
    $raw = 'webex-http-401 Authorization: Bearer supersecret token=abc123 api_key=mykey password=hunter2';
    $sanitized = NotificationErrorSanitizer::sanitize($raw);

    expect($sanitized)->not->toContain('supersecret')
        ->and($sanitized)->not->toContain('abc123')
        ->and($sanitized)->not->toContain('mykey')
        ->and($sanitized)->not->toContain('hunter2')
        ->and($sanitized)->toContain('webex-http-401')
        ->and($sanitized)->toContain('[REDACTED]');
});

it('redacta credenciales en URLs y query params sensibles', function () {
    $raw = 'error https://user:pass@example.test/path?token=abc&foo=bar&api_key=xyz';
    $sanitized = NotificationErrorSanitizer::sanitize($raw);

    expect($sanitized)->not->toContain('user:pass')
        ->and($sanitized)->not->toContain('token=abc')
        ->and($sanitized)->not->toContain('api_key=xyz')
        ->and($sanitized)->toContain('foo=bar')
        ->and($sanitized)->toContain('[REDACTED]');
});

it('limita longitud y preserva diagnóstico útil', function () {
    $raw = 'webex-http-500 '.str_repeat('a', 5000);
    $sanitized = NotificationErrorSanitizer::sanitize($raw);

    expect($sanitized)->toStartWith('webex-http-500')
        ->and(mb_strlen($sanitized))->toBeLessThanOrEqual(2000);
});

it('maneja null, vacío y caracteres de control', function () {
    expect(NotificationErrorSanitizer::sanitize(null))->toBeNull()
        ->and(NotificationErrorSanitizer::sanitize('   '))->toBeNull()
        ->and(NotificationErrorSanitizer::sanitize("ok\x00\x1F"))->toBe('ok');
});

it('no redacta falsos positivos razonables', function () {
    $raw = 'webex-http-429 retry-after=120 no-linked-account';
    $sanitized = NotificationErrorSanitizer::sanitize($raw);

    expect($sanitized)->toContain('webex-http-429')
        ->and($sanitized)->toContain('retry-after=120')
        ->and($sanitized)->toContain('no-linked-account');
});

it('redacta secretos en JSON y no persiste cuerpos completos', function () {
    $raw = 'webex-http-500 body {"error":"bad","authorization":"Bearer abc","token":"secret123","nested":{"password":"pw"},"padding":"'.str_repeat('x', 700).'"}';
    $sanitized = NotificationErrorSanitizer::sanitize($raw);

    expect($sanitized)->not->toContain('abc')
        ->and($sanitized)->not->toContain('secret123')
        ->and($sanitized)->not->toContain('"pw"')
        ->and($sanitized)->toContain('[REDACTED]')
        ->and($sanitized)->toContain('[TRUNCATED]');
});
