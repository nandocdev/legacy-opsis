<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Contracts\NotificationChannelInterface;
use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Modules\NotificationModule\Services\WebexNotificationChannel;
use App\Shared\Enums\NotificationType;
use Illuminate\Support\Facades\Http;

function raDelivery(int $userId): NotificationLogDelivery
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'RA-'.uniqid('', true),
        'references' => ['userIds' => [$userId]],
        'channels' => ['webex'],
    ]));

    return $result->deliveries->firstOrFail()->fresh();
}

final class RaWebexChannelStub implements NotificationChannelInterface
{
    public static ?ChannelSendResult $result = null;

    public function name(): string
    {
        return 'webex';
    }

    public function requiresLinkedAccount(): bool
    {
        return false;
    }

    public function send(ChannelDeliveryContext $context): ChannelSendResult
    {
        return self::$result ?? ChannelSendResult::permanent('no-stub-result');
    }
}

function raRegistry(ChannelSendResult $result): NotificationChannelRegistry
{
    RaWebexChannelStub::$result = $result;
    $registry = new NotificationChannelRegistry;
    $registry->register('webex', RaWebexChannelStub::class);

    return $registry;
}

it('429 con Retry-After numérico usa delay preferido acotado', function () {
    config(['services.webex.bot_token' => 'test-token', 'notifications.delivery.backoff_max_seconds' => 3600]);
    Http::fake(['https://webexapis.com/v1/messages' => Http::response(['message' => 'rate limited'], 429, ['Retry-After' => '120'])]);

    $channel = new WebexNotificationChannel;
    $result = $channel->send(new ChannelDeliveryContext(
        deliveryId: 1, channel: 'webex', userId: 1, externalUserId: 'p1', externalEmail: null,
        notificationType: 'LeaveRequestCreated', sourceModule: 'wfm', severity: 'info', context: [], occurredAt: null,
    ));

    expect($result->retryable)->toBeTrue()
        ->and($result->retryAfterSeconds)->toBe(120);
});

it('429 con Retry-After HTTP-date es soportado', function () {
    config(['services.webex.bot_token' => 'test-token', 'notifications.delivery.backoff_max_seconds' => 3600]);
    $date = gmdate('D, d M Y H:i:s \G\M\T', time() + 90);
    Http::fake(['https://webexapis.com/v1/messages' => Http::response(['message' => 'rate limited'], 429, ['Retry-After' => $date])]);

    $channel = new WebexNotificationChannel;
    $result = $channel->send(new ChannelDeliveryContext(
        deliveryId: 1, channel: 'webex', userId: 1, externalUserId: 'p1', externalEmail: null,
        notificationType: 'LeaveRequestCreated', sourceModule: 'wfm', severity: 'info', context: [], occurredAt: null,
    ));

    expect($result->retryable)->toBeTrue()
        ->and($result->retryAfterSeconds)->toBeGreaterThanOrEqual(1)
        ->and($result->retryAfterSeconds)->toBeLessThanOrEqual(120);
});

it('header ausente, inválido o excesivo hace fallback a backoff existente', function () {
    config(['services.webex.bot_token' => 'test-token', 'notifications.delivery.backoff_max_seconds' => 300]);

    $currentHeaders = [];
    Http::fake(function () use (&$currentHeaders) {
        return Http::response(['message' => 'rate limited'], 429, $currentHeaders);
    });

    $cases = [null, '', 'abc', '-5', '0', '999999'];
    foreach ($cases as $header) {
        $currentHeaders = $header === null ? [] : ['Retry-After' => $header];
        $channel = new WebexNotificationChannel;
        $result = $channel->send(new ChannelDeliveryContext(
            deliveryId: 1, channel: 'webex', userId: 1, externalUserId: 'p1', externalEmail: null,
            notificationType: 'LeaveRequestCreated', sourceModule: 'wfm', severity: 'info', context: [], occurredAt: null,
        ));

        if ($header === '999999') {
            expect($result->retryAfterSeconds)->toBe(300);
        } else {
            expect($result->retryAfterSeconds)->toBeNull();
        }
    }
});

it('5xx sin Retry-After es reintentable con fallback a backoff', function () {
    config(['services.webex.bot_token' => 'test-token']);
    Http::fake(['https://webexapis.com/v1/messages' => Http::response(['message' => 'server error'], 503)]);

    $channel = new WebexNotificationChannel;
    $result = $channel->send(new ChannelDeliveryContext(
        deliveryId: 1, channel: 'webex', userId: 1, externalUserId: 'p1', externalEmail: null,
        notificationType: 'LeaveRequestCreated', sourceModule: 'wfm', severity: 'info', context: [], occurredAt: null,
    ));

    expect($result->retryable)->toBeTrue()
        ->and($result->retryAfterSeconds)->toBeNull();
});

it('4xx permanente no se vuelve reintentable', function () {
    config(['services.webex.bot_token' => 'test-token']);
    Http::fake(['https://webexapis.com/v1/messages' => Http::response(['message' => 'bad request'], 400, ['Retry-After' => '60'])]);

    $channel = new WebexNotificationChannel;
    $result = $channel->send(new ChannelDeliveryContext(
        deliveryId: 1, channel: 'webex', userId: 1, externalUserId: 'p1', externalEmail: null,
        notificationType: 'LeaveRequestCreated', sourceModule: 'wfm', severity: 'info', context: [], occurredAt: null,
    ));

    expect($result->ok)->toBeFalse()
        ->and($result->retryable)->toBeFalse();
});

it('scheduleRetry usa Retry-After como delay preferido acotado, no suma al backoff', function () {
    config(['notifications.delivery.backoff_max_seconds' => 600, 'notifications.delivery.backoff_base_seconds' => 60]);
    $user = User::factory()->create();
    $delivery = raDelivery($user->id);

    $job = new ProcessNotificationDeliveryJob($delivery->id);
    $registry = raRegistry(ChannelSendResult::retryable('webex-http-429', 429, [], 120));
    $job->handle($registry, app(NotificationActivationPolicy::class));

    $fresh = $delivery->fresh();
    expect($fresh->status)->toBe('pending')
        ->and($fresh->next_retry_at)->not->toBeNull()
        ->and((int) abs(now()->diffInSeconds($fresh->next_retry_at)))->toBeGreaterThanOrEqual(110)
        ->and((int) abs(now()->diffInSeconds($fresh->next_retry_at)))->toBeLessThanOrEqual(130);
});
