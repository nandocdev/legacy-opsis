<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Models\Channel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

function ciscoWebhookRequest(
    TestCase $test,
    string $method,
    string $uri,
    array $payload,
    string $ip = '203.0.113.42',
    ?string $secret = 'webhook-secret',
    ?string $signature = null,
): TestResponse {
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $signature ??= hash_hmac('sha256', $body, (string) $secret);

    return $test->call($method, $uri, [], [], [], [
        'REMOTE_ADDR' => $ip,
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_CISCO_SIGNATURE' => $signature,
    ], $body);
}

beforeEach(function () {
    Cache::forget('call_queues:names');

    config()->set('contact-center.cisco_webhook_ips', ['203.0.113.42']);
    config()->set('contact-center.cisco_webhook_secret', 'webhook-secret');

    $channel = Channel::create([
        'id' => Str::ulid(),
        'name' => 'Canal Webhook',
        'description' => 'Canal de pruebas',
        'is_active' => true,
    ]);

    $this->queue = CallQueue::create([
        'name' => 'Cola Webhook',
        'description' => 'Cola de pruebas',
        'is_active' => true,
        'channel_id' => $channel->id,
    ]);

    Cache::forget('call_queues:names');
});

it('rechaza webhooks cisco cuando la lista de IPs está vacía (fail-closed)', function () {
    config()->set('contact-center.cisco_webhook_ips', []);

    $response = ciscoWebhookRequest($this, 'POST', route('contact-center.call-start'), [
        'call_id' => 'CISCO-FAILOPEN-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ]);

    $response->assertForbidden();
    expect(CallRecord::count())->toBe(0);
});

it('rechaza webhooks cisco desde IPs no autorizadas', function () {
    $response = ciscoWebhookRequest($this, 'POST', route('contact-center.call-start'), [
        'call_id' => 'CISCO-IP-DENIED-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ], ip: '198.51.100.7');

    $response->assertForbidden();
    expect(CallRecord::count())->toBe(0);
});

it('rechaza webhooks cisco sin secreto configurado o con firma inválida', function () {
    $payload = [
        'call_id' => 'CISCO-SIGNATURE-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];

    ciscoWebhookRequest($this, 'POST', route('contact-center.call-start'), $payload, signature: 'firma-invalida')
        ->assertForbidden();

    config()->set('contact-center.cisco_webhook_secret', '');
    ciscoWebhookRequest($this, 'POST', route('contact-center.call-start'), $payload)
        ->assertForbidden();

    config()->set('contact-center.cisco_webhook_secret', '   ');
    ciscoWebhookRequest($this, 'POST', route('contact-center.call-start'), $payload)
        ->assertForbidden();

    expect(CallRecord::count())->toBe(0);
});

it('valida la firma HMAC SHA-256 hexadecimal con un vector fijo', function () {
    $body = '{"call_id":"CISCO-VECTOR-1","queue_name":"Cola Webhook","ani":"6612-3456","timestamp":"2026-12-29T10:00:00Z"}';
    $expectedSignature = '0481abf9228a7d56904593efda86ed7600a69d6467539524076e9ebc80f974c3';

    $response = $this->call('POST', route('contact-center.call-start'), [], [], [], [
        'REMOTE_ADDR' => '203.0.113.42',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_CISCO_SIGNATURE' => 'sha256='.strtoupper($expectedSignature),
    ], $body);

    $response->assertCreated();
    expect(CallRecord::where('cisco_call_id', 'CISCO-VECTOR-1')->exists())->toBeTrue();
});

it('acepta webhooks cisco firmados desde IP autorizada y es idempotente en start', function () {
    $payload = [
        'call_id' => 'CISCO-IDEMPOTENT-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];

    $first = ciscoWebhookRequest($this, 'POST', route('contact-center.call-start'), $payload);
    $first->assertCreated()->assertJsonPath('queueName', $this->queue->name);

    $second = ciscoWebhookRequest($this, 'POST', route('contact-center.call-start'), $payload);
    $second->assertOk()->assertJsonPath('callRecordId', $first->json('callRecordId'));

    expect(CallRecord::count())->toBe(1)
        ->and(CallRecord::first()->cisco_call_id)->toBe('CISCO-IDEMPOTENT-1');
});

it('protege y hace idempotente el cierre de llamadas', function () {
    $record = CallRecord::create([
        'cisco_call_id' => 'CISCO-CLOSE-1',
        'queue_id' => $this->queue->id,
        'phone_number' => '6612-3456',
        'ivr_started_at' => now()->subMinutes(5),
        'status' => 'pending_operator',
    ]);

    $payload = [
        'call_id' => 'CISCO-CLOSE-1',
        'end_timestamp' => '2026-12-29T10:05:00Z',
        'call_status' => 'closed',
    ];

    ciscoWebhookRequest($this, 'PUT', route('contact-center.call-close', ['id' => $record->id]), $payload, signature: 'invalida')
        ->assertForbidden();

    $first = ciscoWebhookRequest($this, 'PUT', route('contact-center.call-close', ['id' => $record->id]), $payload);
    $first->assertOk()->assertJsonPath('status', 'closed');

    $closedAt = $record->refresh()->closed_at?->toIso8601String();
    expect($closedAt)->not->toBeNull();

    $secondPayload = array_merge($payload, [
        'end_timestamp' => '2026-12-29T10:09:00Z',
        'call_status' => 'abandoned',
    ]);

    $second = ciscoWebhookRequest($this, 'PUT', route('contact-center.call-close', ['id' => $record->id]), $secondPayload);
    $second->assertOk()->assertJsonPath('status', 'closed');

    expect($record->refresh()->closed_at?->toIso8601String())->toBe($closedAt)
        ->and($record->status)->toBe('closed');
});

it('aplica throttle a los endpoints webhook cisco', function () {
    foreach (['contact-center.call-start', 'contact-center.call-close'] as $routeName) {
        $route = Route::getRoutes()->getByName($routeName);

        expect($route)->not->toBeNull()
            ->and($route->gatherMiddleware())->toContain('throttle:60,1');
    }
});
