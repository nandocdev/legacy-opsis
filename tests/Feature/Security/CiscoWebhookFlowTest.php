<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Models\Channel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

function ciscoWebhookFlowRequest(
    TestCase $test,
    string $method,
    string $uri,
    array $payload,
    string $ip = '203.0.113.42',
    ?string $secret = 'webhook-secret',
    string|false|null $signature = null,
    ?string $rawBody = null,
    array $extraServer = [],
): TestResponse {
    $body = $rawBody ?? json_encode($payload, JSON_THROW_ON_ERROR);

    if ($signature === null) {
        $signature = hash_hmac('sha256', $body, (string) $secret);
    }

    $server = array_merge([
        'REMOTE_ADDR' => $ip,
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $extraServer);

    if ($signature !== false) {
        $server['HTTP_X_CISCO_SIGNATURE'] = $signature;
    }

    return $test->call($method, $uri, [], [], [], $server, $body);
}

beforeEach(function () {
    Cache::forget('call_queues:names');

    config()->set('contact-center.cisco_webhook_ips', ['203.0.113.42']);
    config()->set('contact-center.cisco_webhook_secret', 'webhook-secret');
    config()->set('trustedproxy.proxies', null);

    $channel = Channel::create([
        'id' => Str::ulid(),
        'name' => 'Canal Flujo Webhook',
        'description' => 'Canal de pruebas de flujo',
        'is_active' => true,
    ]);

    $this->queue = CallQueue::create([
        'name' => 'Cola Flujo Webhook',
        'description' => 'Cola de pruebas de flujo',
        'is_active' => true,
        'channel_id' => $channel->id,
    ]);

    Cache::forget('call_queues:names');
});

it('mantiene las rutas Cisco fuera del grupo web y ejecuta HMAC antes que throttle', function () {
    foreach (['contact-center.call-start', 'contact-center.call-close'] as $routeName) {
        $route = Route::getRoutes()->getByName($routeName);

        expect($route)->not->toBeNull();

        $middleware = $route->gatherMiddleware();
        $hmacPosition = array_search('cisco.webhook', $middleware, true);
        $throttlePosition = array_search('throttle:60,1', $middleware, true);

        expect($middleware)->not->toContain('web')
            ->and($middleware)->not->toContain(PreventRequestForgery::class)
            ->and($middleware)->not->toContain(StartSession::class)
            ->and($hmacPosition)->not->toBeFalse()
            ->and($throttlePosition)->not->toBeFalse()
            ->and($hmacPosition)->toBeLessThan($throttlePosition);
    }
});

it('rechaza firmas ausentes, incorrectas y malformadas sin escribir', function () {
    $payload = [
        'call_id' => 'CISCO-FLOW-INVALID-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];

    ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), $payload, signature: false)
        ->assertForbidden();

    $malformed = [
        '',
        'no-es-una-firma',
        'sha256=',
        'sha256=zzzz',
        'md5=deadbeef',
        str_repeat('a', 63),
        str_repeat('a', 65),
        str_repeat('0', 64),
    ];

    foreach ($malformed as $signature) {
        ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), $payload, signature: $signature)
            ->assertForbidden();
    }

    expect(CallRecord::count())->toBe(0);
});

it('rechaza un cuerpo alterado después de firmar sin escribir', function () {
    $original = [
        'call_id' => 'CISCO-FLOW-ALTERED-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];
    $signature = hash_hmac('sha256', json_encode($original, JSON_THROW_ON_ERROR), 'webhook-secret');

    $altered = array_merge($original, ['ani' => '6612-9999']);

    ciscoWebhookFlowRequest(
        $this,
        'POST',
        route('contact-center.call-start'),
        $altered,
        signature: $signature,
    )->assertForbidden();

    expect(CallRecord::count())->toBe(0);
});

it('rechaza payload firmado inválido sin escrituras', function () {
    $invalidStart = [
        'call_id' => 'CISCO-FLOW-INVALID-PAYLOAD-1',
        'queue_name' => $this->queue->name,
        'ani' => 'invalido',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];

    ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), $invalidStart)
        ->assertUnprocessable();

    expect(CallRecord::count())->toBe(0);

    $record = CallRecord::create([
        'cisco_call_id' => 'CISCO-FLOW-CLOSE-1',
        'queue_id' => $this->queue->id,
        'phone_number' => '6612-3456',
        'ivr_started_at' => now()->subMinutes(5),
        'status' => 'pending_operator',
    ]);

    ciscoWebhookFlowRequest($this, 'PUT', route('contact-center.call-close', ['id' => $record->id]), [
        'call_id' => 'OTRO-CALL-ID',
        'end_timestamp' => '2026-12-29T10:05:00Z',
        'call_status' => 'closed',
    ])->assertUnprocessable();

    expect($record->refresh()->status)->toBe('pending_operator')
        ->and($record->closed_at)->toBeNull()
        ->and($record->ivr_ended_at)->toBeNull();
});

it('rechaza cierre con firma inválida sin modificar el registro', function () {
    $record = CallRecord::create([
        'cisco_call_id' => 'CISCO-FLOW-CLOSE-DENIED-1',
        'queue_id' => $this->queue->id,
        'phone_number' => '6612-3456',
        'ivr_started_at' => now()->subMinutes(5),
        'status' => 'pending_operator',
    ]);

    ciscoWebhookFlowRequest($this, 'PUT', route('contact-center.call-close', ['id' => $record->id]), [
        'call_id' => 'CISCO-FLOW-CLOSE-DENIED-1',
        'end_timestamp' => '2026-12-29T10:05:00Z',
        'call_status' => 'closed',
    ], signature: 'firma-invalida')->assertForbidden();

    expect($record->refresh()->status)->toBe('pending_operator')
        ->and($record->closed_at)->toBeNull()
        ->and($record->ivr_ended_at)->toBeNull();
});

it('no expone el secreto ni la firma en la respuesta de rechazo', function () {
    $secret = 'secreto-super-sensible-hmac01';
    config()->set('contact-center.cisco_webhook_secret', $secret);

    Log::spy();

    $signature = 'firma-incorrecta-super-sensible-hmac01';
    $response = ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), [
        'call_id' => 'CISCO-FLOW-LEAK-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ], signature: $signature);

    $response->assertForbidden();

    expect($response->getContent())
        ->not->toContain($secret)
        ->not->toContain($signature)
        ->not->toContain('webhook-secret');

    Log::shouldNotHaveReceived('error');
});

it('no confía en X-Forwarded-For si no hay proxies configurados', function () {
    $payload = [
        'call_id' => 'CISCO-FLOW-XFF-UNTRUSTED-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];

    ciscoWebhookFlowRequest(
        $this,
        'POST',
        route('contact-center.call-start'),
        $payload,
        ip: '198.51.100.7',
        extraServer: ['HTTP_X_FORWARDED_FOR' => '203.0.113.42'],
    )->assertForbidden();

    expect(CallRecord::count())->toBe(0);
});

it('resuelve la IP real solo a través de proxies confiables configurados', function () {
    config()->set('trustedproxy.proxies', ['10.0.0.10']);

    $payload = [
        'call_id' => 'CISCO-FLOW-XFF-TRUSTED-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];

    ciscoWebhookFlowRequest(
        $this,
        'POST',
        route('contact-center.call-start'),
        $payload,
        ip: '10.0.0.10',
        extraServer: ['HTTP_X_FORWARDED_FOR' => '203.0.113.42'],
    )->assertCreated();

    expect(CallRecord::where('cisco_call_id', 'CISCO-FLOW-XFF-TRUSTED-1')->count())->toBe(1);

    ciscoWebhookFlowRequest(
        $this,
        'POST',
        route('contact-center.call-start'),
        array_merge($payload, ['call_id' => 'CISCO-FLOW-XFF-UNTRUSTED-2']),
        ip: '198.51.100.7',
        extraServer: ['HTTP_X_FORWARDED_FOR' => '203.0.113.42'],
    )->assertForbidden();

    expect(CallRecord::where('cisco_call_id', 'CISCO-FLOW-XFF-UNTRUSTED-2')->exists())->toBeFalse();
});

it('no consume cuota de throttle en peticiones no autenticadas', function () {
    $payload = [
        'call_id' => 'CISCO-FLOW-THROTTLE-AUTH-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];

    for ($i = 0; $i < 65; $i++) {
        ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), $payload, signature: false)
            ->assertForbidden();
    }

    ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), $payload)
        ->assertCreated();

    expect(CallRecord::count())->toBe(1);
});

it('aplica throttle a peticiones autenticadas después de HMAC', function () {
    for ($i = 0; $i < 60; $i++) {
        ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), [
            'call_id' => 'CISCO-FLOW-THROTTLE-'.$i,
            'queue_name' => $this->queue->name,
            'ani' => '6612-3456',
            'timestamp' => '2026-12-29T10:00:00Z',
        ])->assertCreated();
    }

    ciscoWebhookFlowRequest($this, 'POST', route('contact-center.call-start'), [
        'call_id' => 'CISCO-FLOW-THROTTLE-60',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ])->assertTooManyRequests();

    expect(CallRecord::count())->toBe(60);
});
