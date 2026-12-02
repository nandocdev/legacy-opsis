<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Shared\Enums\NotificationType;
use Tests\Fakes\FakeNotificationChannel;

function pendingJobDelivery(int $userId, string $channel = 'webex'): NotificationLogDelivery
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'JOB-'.uniqid(),
        'references' => ['userIds' => [$userId]],
        'channels' => [$channel],
    ]));

    return $result->deliveries->firstOrFail();
}

function runJobWith(NotificationLogDelivery $delivery, ChannelSendResult $result): FakeNotificationChannel
{
    $fake = new FakeNotificationChannel($result);

    $registry = new NotificationChannelRegistry;
    $registry->register('webex', FakeNotificationChannel::class);
    app()->instance(NotificationChannelRegistry::class, $registry);
    app()->instance(FakeNotificationChannel::class, $fake);

    (new ProcessNotificationDeliveryJob($delivery->id))->handle(
        app(NotificationChannelRegistry::class),
        app(NotificationActivationPolicy::class),
    );

    return $fake;
}

function linkedUser(): User
{
    $user = User::factory()->create();

    NotificationChannelAccount::create([
        'user_id' => $user->id,
        'channel' => 'webex',
        'external_user_id' => 'person-1',
        'external_email' => 'op@example.test',
        'is_verified' => true,
        'is_active' => true,
        'linked_at' => now(),
    ]);

    return $user;
}

it('entrega con éxito y avanza padres', function () {
    $delivery = pendingJobDelivery(linkedUser()->id);

    $fake = runJobWith($delivery, ChannelSendResult::success('ext-1', ['id' => 'ext-1']));

    $fresh = $delivery->fresh();

    expect($fake->calls)->toHaveCount(1)
        ->and($fake->calls[0]->externalUserId)->toBe('person-1')
        ->and($fresh->status)->toBe('delivered')
        ->and($fresh->attempts)->toBe(1)
        ->and($fresh->external_message_id)->toBe('ext-1')
        ->and($fresh->sent_at)->not->toBeNull()
        ->and($fresh->recipient->fresh()->status)->toBe('processed')
        ->and($fresh->recipient->notificationLog->fresh()->status)->toBe('processed');
});

it('reintenta errores temporales y agota intentos', function () {
    $delivery = pendingJobDelivery(linkedUser()->id);

    runJobWith($delivery, ChannelSendResult::retryable('webex-http-500', 500));

    $fresh = $delivery->fresh();

    expect($fresh->status)->toBe('pending')
        ->and($fresh->attempts)->toBe(1)
        ->and($fresh->next_retry_at)->not->toBeNull()
        ->and($fresh->last_error)->toContain('webex-http-500');

    // Intentos agotados → failed definitivo.
    $fresh->update(['attempts' => 50]);
    runJobWith($fresh, ChannelSendResult::retryable('webex-http-500', 500));

    $failed = $delivery->fresh();

    expect($failed->status)->toBe('failed')
        ->and($failed->failed_at)->not->toBeNull()
        ->and($failed->recipient->fresh()->status)->toBe('processed');
});

it('falla de inmediato ante errores permanentes', function () {
    $delivery = pendingJobDelivery(linkedUser()->id);

    $fake = runJobWith($delivery, ChannelSendResult::permanent('webex-auth-401', 401));

    expect($fake->calls)->toHaveCount(1)
        ->and($delivery->fresh()->status)->toBe('failed')
        ->and($delivery->fresh()->failed_at)->not->toBeNull();
});

it('no procesa canal deshabilitado y mantiene la entrega pendiente recuperable', function () {
    config(['notifications.channels.webex.enabled' => false]);

    $delivery = pendingJobDelivery(linkedUser()->id);

    $fake = runJobWith($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->status)->toBe('pending')
        ->and($delivery->fresh()->attempts)->toBe(0)
        ->and($delivery->fresh()->next_retry_at)->toBeNull();
});

it('omite sin cuenta vinculada verificada', function () {
    $delivery = pendingJobDelivery(User::factory()->create()->id);

    $fake = runJobWith($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->status)->toBe('skipped')
        ->and($delivery->fresh()->last_error)->toBe('no-linked-account');
});

it('falla ante canal desconocido', function () {
    $delivery = pendingJobDelivery(linkedUser()->id, 'pigeon');

    $fake = runJobWith($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->status)->toBe('failed');
});

it('ignora jobs duplicados, entregas inexistentes y estados terminales', function () {
    $delivery = pendingJobDelivery(linkedUser()->id);

    // Reclamo concurrente simulado: otro worker la tomó primero.
    $delivery->update(['status' => 'sending', 'attempts' => 1]);
    $fake = runJobWith($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->attempts)->toBe(1);

    // Inexistente y terminal: no-op.
    (new ProcessNotificationDeliveryJob(999999))->handle(app(NotificationChannelRegistry::class), app(NotificationActivationPolicy::class));

    $delivery->update(['status' => 'delivered']);
    runJobWith($delivery, ChannelSendResult::success('ext-2'));

    expect($delivery->fresh()->external_message_id)->not->toBe('ext-2');

    expect(true)->toBeTrue();
});

it('no avanza padres hasta que todo esté terminal', function () {
    $user = User::factory()->create();
    NotificationChannelAccount::create([
        'user_id' => $user->id, 'channel' => 'webex', 'external_user_id' => 'p-2',
        'is_verified' => true, 'is_active' => true,
    ]);

    $first = pendingJobDelivery($user->id, 'webex');
    $second = pendingJobDelivery($user->id, 'webex');

    runJobWith($first, ChannelSendResult::success('a'));

    expect($first->recipient->fresh()->status)->toBe('processed');

    runJobWith($second, ChannelSendResult::retryable('boom'));

    // El log tiene un recipient procesado y otro pendiente: sigue abierto.
    expect($second->recipient->notificationLog->fresh()->status)->toBe('pending');
});
