<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Cisco\CiscoFinesseClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('services.uccx.url_base', 'https://uccx.test');
    config()->set('services.uccx.username', 'user');
    config()->set('services.uccx.password', 'secret');
    config()->set('services.uccx.max_retries', 0);
    config()->set('services.uccx.circuit_breaker_threshold', 2);
    config()->set('services.uccx.circuit_breaker_reset_seconds', 60);

    Cache::flush();
});

it('registra un solo fallo por petición y abre el circuit breaker al alcanzar el umbral', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://uccx.test/*' => Http::response('<Error>Unavailable</Error>', 503),
    ]);

    $client = new CiscoFinesseClient;

    foreach ([1, 2] as $expectedFailures) {
        try {
            $client->get('Users');
        } catch (Exception) {
            // Se espera la excepción HTTP; el contador es lo que se valida.
        }

        expect((int) Cache::get('cisco_circuit_breaker_failures'))->toBe($expectedFailures);
    }

    expect(fn () => $client->get('Users'))
        ->toThrow(Exception::class, 'Circuit breaker abierto');
});
