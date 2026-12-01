<?php

declare(strict_types=1);

use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\Services\WebexNotificationChannel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function webexContext(array $overrides = []): ChannelDeliveryContext
{
    $args = array_merge([
        'deliveryId' => 1,
        'channel' => 'webex',
        'userId' => 1,
        'externalUserId' => 'person-1',
        'externalEmail' => 'op@example.test',
        'notificationType' => 'leave_request.created',
        'sourceModule' => 'wfm',
        'severity' => 'info',
        'context' => ['leave_id' => 3],
    ], $overrides);

    return new ChannelDeliveryContext(...$args);
}

function webexChannel(): WebexNotificationChannel
{
    config(['services.webex.bot_token' => 'test-token']);

    return new WebexNotificationChannel;
}

it('envía a toPersonId y devuelve el id externo', function () {
    Http::fake(['*' => Http::response(['id' => 'msg-9'], 200)]);

    $result = webexChannel()->send(webexContext());

    expect($result->ok)->toBeTrue()
        ->and($result->externalMessageId)->toBe('msg-9')
        ->and($result->retryable)->toBeFalse();

    Http::assertSent(fn (Request $r) => $r['toPersonId'] === 'person-1'
        && ! isset($r['roomId'])
        && str_contains($r['markdown'], 'leave_request.created'));
});

it('usa email solo sin person id y rechaza sin destino', function () {
    Http::fake(['*' => Http::response(['id' => 'm'], 200)]);

    $result = webexChannel()->send(webexContext(['externalUserId' => null]));

    expect($result->ok)->toBeTrue();

    Http::assertSent(fn (Request $r) => ($r['toPersonEmail'] ?? null) === 'op@example.test');

    $noDest = webexChannel()->send(webexContext(['externalUserId' => null, 'externalEmail' => null]));

    expect($noDest->ok)->toBeFalse()->and($noDest->retryable)->toBeFalse();
});

it('marca 5xx como reintentables', function () {
    Http::fake(['*' => Http::response(['message' => 'busy'], 500)]);

    expect(webexChannel()->send(webexContext())->retryable)->toBeTrue();
});

it('marca 429 como reintentable', function () {
    Http::fake(['*' => Http::response(['message' => 'slow'], 429)]);

    expect(webexChannel()->send(webexContext())->retryable)->toBeTrue();
});

it('marca 401 como permanente', function () {
    Http::fake(['*' => Http::response(['message' => 'no'], 401)]);

    $auth = webexChannel()->send(webexContext());

    expect($auth->ok)->toBeFalse()->and($auth->retryable)->toBeFalse();
});

it('marca 400 como permanente', function () {
    Http::fake(['*' => Http::response(['message' => 'bad'], 400)]);

    expect(webexChannel()->send(webexContext())->retryable)->toBeFalse();
});

it('trata timeouts como reintentables y nunca null como éxito', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    $result = webexChannel()->send(webexContext());

    expect($result->ok)->toBeFalse()->and($result->retryable)->toBeTrue();
});

it('falla permanente sin token configurado', function () {
    config(['services.webex.bot_token' => '']);

    $result = (new WebexNotificationChannel)->send(webexContext());

    expect($result->ok)->toBeFalse()->and($result->retryable)->toBeFalse();

    Http::assertNothingSent();
});
