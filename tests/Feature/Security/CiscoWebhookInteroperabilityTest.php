<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Models\Channel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Process\Process;
use Tests\TestCase;

function hmac02ExamplesDir(): string
{
    return base_path('docs/integrations/cisco-sbc/examples');
}

function hmac02RuntimeAvailable(string $binary, array $versionArgs): bool
{
    try {
        $process = new Process([$binary, ...$versionArgs]);
        $process->run();

        return $process->isSuccessful();
    } catch (Throwable) {
        return false;
    }
}

function hmac02Sign(string $secret, string $body, string $runtime = 'php'): string
{
    $dir = hmac02ExamplesDir();

    [$binary, $script, $versionArgs] = match ($runtime) {
        'python' => ['python3', $dir.'/sign_hmac.py', ['--version']],
        'node' => ['node', $dir.'/sign_hmac.js', ['--version']],
        'openssl' => ['bash', $dir.'/sign_hmac.sh', ['--version']],
        default => [PHP_BINARY, $dir.'/sign_hmac.php', ['-v']],
    };

    if (! hmac02RuntimeAvailable($binary, $versionArgs)) {
        $binary = PHP_BINARY;
        $script = $dir.'/sign_hmac.php';
    }

    $process = new Process([$binary, $script, $secret]);
    $process->setInput($body);
    $process->run();

    if (! $process->isSuccessful()) {
        throw new RuntimeException("Signer {$runtime} falló: ".$process->getErrorOutput());
    }

    $signature = trim($process->getOutput());

    if (preg_match('/^[a-f0-9]{64}$/', $signature) !== 1) {
        throw new RuntimeException("Firma inválida del signer {$runtime}: {$signature}");
    }

    return $signature;
}

function hmac02Request(
    TestCase $test,
    string $method,
    string $uri,
    string $body,
    string $signature,
    string $ip = '203.0.113.42',
): TestResponse {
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
    config()->set('contact-center.cisco_webhook_secret', 'hmac02-integration-secret');
    config()->set('contact-center.cisco_webhook_secret_previous', null);
    config()->set('contact-center.cisco_webhook_signature_header', 'X-Cisco-Signature');
    config()->set('trustedproxy.proxies', null);

    $channel = Channel::create([
        'id' => Str::ulid(),
        'name' => 'Canal HMAC-02',
        'description' => 'Canal de pruebas HMAC-02',
        'is_active' => true,
    ]);

    $this->queue = CallQueue::create([
        'name' => 'Cola Demo',
        'description' => 'Cola de pruebas HMAC-02',
        'is_active' => true,
        'channel_id' => $channel->id,
    ]);

    Cache::forget('call_queues:names');
});

it('genera firmas idénticas con ejemplos independientes para el vector fijo', function () {
    $vectors = json_decode(file_get_contents(hmac02ExamplesDir().'/vectors.json'), true, flags: JSON_THROW_ON_ERROR);
    $runtimes = [
        'php' => [PHP_BINARY, ['-v']],
        'python' => ['python3', ['--version']],
        'node' => ['node', ['--version']],
        'openssl' => ['bash', ['--version']],
    ];

    $verified = 0;

    foreach ($runtimes as $runtime => [$binary, $versionArgs]) {
        if (! hmac02RuntimeAvailable($binary, $versionArgs)) {
            continue;
        }

        foreach (['start', 'close'] as $operation) {
            $signature = hmac02Sign($vectors['secret'], $vectors[$operation]['body'], $runtime);

            expect($signature)->toBe($vectors[$operation]['signature']);
        }

        $verified++;
    }

    expect($verified)->toBeGreaterThanOrEqual(1);
});

it('acepta start firmado por un emisor externo independiente y es idempotente', function () {
    $payload = [
        'call_id' => 'CISCO-HMAC02-START-1',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $signature = hmac02Sign('hmac02-integration-secret', $body, 'python');

    $first = hmac02Request($this, 'POST', route('contact-center.call-start'), $body, $signature);
    $first->assertCreated()->assertJsonPath('queueName', $this->queue->name);

    $replay = hmac02Request($this, 'POST', route('contact-center.call-start'), $body, $signature);
    $replay->assertOk()->assertJsonPath('callRecordId', $first->json('callRecordId'));

    $alteredBody = json_encode(array_merge($payload, ['ani' => '6612-9999']), JSON_THROW_ON_ERROR);
    hmac02Request($this, 'POST', route('contact-center.call-start'), $alteredBody, $signature)
        ->assertForbidden();

    $trailingNewlineBody = $body."\n";
    hmac02Request($this, 'POST', route('contact-center.call-start'), $trailingNewlineBody, $signature)
        ->assertForbidden();

    expect(CallRecord::where('cisco_call_id', 'CISCO-HMAC02-START-1')->count())->toBe(1);
});

it('acepta close firmado por un emisor externo independiente y es idempotente', function () {
    $record = CallRecord::create([
        'cisco_call_id' => 'CISCO-HMAC02-CLOSE-1',
        'queue_id' => $this->queue->id,
        'phone_number' => '6612-3456',
        'ivr_started_at' => now()->subMinutes(5),
        'status' => 'pending_operator',
    ]);

    $payload = [
        'call_id' => 'CISCO-HMAC02-CLOSE-1',
        'end_timestamp' => '2026-12-29T10:05:00Z',
        'call_status' => 'closed',
    ];
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $signature = hmac02Sign('hmac02-integration-secret', $body, 'python');
    $uri = route('contact-center.call-close', ['id' => $record->id]);

    hmac02Request($this, 'PUT', $uri, $body, $signature)
        ->assertOk()
        ->assertJsonPath('status', 'closed');

    $closedAt = $record->refresh()->closed_at?->toIso8601String();
    expect($closedAt)->not->toBeNull();

    hmac02Request($this, 'PUT', $uri, $body, $signature)
        ->assertOk()
        ->assertJsonPath('status', 'closed');

    $alteredBody = json_encode(array_merge($payload, ['call_status' => 'abandoned']), JSON_THROW_ON_ERROR);
    hmac02Request($this, 'PUT', $uri, $alteredBody, $signature)
        ->assertForbidden();

    expect($record->refresh()->closed_at?->toIso8601String())->toBe($closedAt)
        ->and($record->status)->toBe('closed');
});

it('permite rotación con secreto anterior y luego rechaza el secreto antiguo', function () {
    config()->set('contact-center.cisco_webhook_secret', 'hmac02-secret-new');
    config()->set('contact-center.cisco_webhook_secret_previous', 'hmac02-secret-old');

    $payload = [
        'call_id' => 'CISCO-HMAC02-ROTATE-OLD',
        'queue_name' => $this->queue->name,
        'ani' => '6612-3456',
        'timestamp' => '2026-12-29T10:00:00Z',
    ];
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $oldSignature = hmac02Sign('hmac02-secret-old', $body, 'php');

    hmac02Request($this, 'POST', route('contact-center.call-start'), $body, $oldSignature)
        ->assertCreated();

    config()->set('contact-center.cisco_webhook_secret_previous', null);

    $rotatedPayload = array_merge($payload, ['call_id' => 'CISCO-HMAC02-ROTATE-OLD-2']);
    $rotatedBody = json_encode($rotatedPayload, JSON_THROW_ON_ERROR);
    $oldSignature2 = hmac02Sign('hmac02-secret-old', $rotatedBody, 'php');

    hmac02Request($this, 'POST', route('contact-center.call-start'), $rotatedBody, $oldSignature2)
        ->assertForbidden();

    $newSignature = hmac02Sign('hmac02-secret-new', $rotatedBody, 'php');
    hmac02Request($this, 'POST', route('contact-center.call-start'), $rotatedBody, $newSignature)
        ->assertCreated();

    config()->set('contact-center.cisco_webhook_secret', '');
    config()->set('contact-center.cisco_webhook_secret_previous', 'hmac02-secret-old');

    $failClosedPayload = array_merge($payload, ['call_id' => 'CISCO-HMAC02-ROTATE-FAILCLOSED']);
    $failClosedBody = json_encode($failClosedPayload, JSON_THROW_ON_ERROR);
    $deviceSignature = hmac02Sign('hmac02-secret-old', $failClosedBody, 'php');

    hmac02Request($this, 'POST', route('contact-center.call-start'), $failClosedBody, $deviceSignature)
        ->assertForbidden();

    expect(CallRecord::where('cisco_call_id', 'like', 'CISCO-HMAC02-ROTATE-%')->count())->toBe(2);
});
