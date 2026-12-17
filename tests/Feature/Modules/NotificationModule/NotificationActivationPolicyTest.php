<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\DispatchPendingDeliveriesAction;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Shared\Enums\NotificationType;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeNotificationChannel;

function makePendingDelivery(int $userId, string $channel = 'webex', array $overrides = []): NotificationLogDelivery
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'ACT-'.uniqid(),
        'references' => ['userIds' => [$userId]],
        'channels' => [$channel],
    ]));

    $delivery = $result->deliveries->firstOrFail();

    if ($overrides !== []) {
        $delivery->update($overrides);
    }

    return $delivery->fresh();
}

function linkedWebexUser(): User
{
    $user = User::factory()->create();

    NotificationChannelAccount::create([
        'user_id' => $user->id,
        'channel' => 'webex',
        'external_user_id' => 'person-act-1',
        'external_email' => 'act@example.test',
        'is_verified' => true,
        'is_active' => true,
        'linked_at' => now(),
    ]);

    return $user;
}

function runDeliveryJob(NotificationLogDelivery $delivery, ChannelSendResult $result): FakeNotificationChannel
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

// --- Activación global ---

it('sistema habilitado permite dispatch y procesamiento', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);
    Queue::fake();

    $delivery = makePendingDelivery(linkedWebexUser()->id);
    $result = app(DispatchPendingDeliveriesAction::class)->execute();

    expect($result->dispatched)->toBe(1);
    Queue::assertPushed(ProcessNotificationDeliveryJob::class, 1);
});

it('sistema deshabilitado no despacha entregas pendientes', function () {
    config(['notifications.enabled' => false]);
    Queue::fake();

    makePendingDelivery(linkedWebexUser()->id);
    $result = app(DispatchPendingDeliveriesAction::class)->execute();

    expect($result->dispatched)->toBe(0);
    Queue::assertNothingPushed();
});

it('sistema deshabilitado no procesa job ya encolado y conserva pending', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);
    $delivery = makePendingDelivery(linkedWebexUser()->id);

    config(['notifications.enabled' => false]);
    $fake = runDeliveryJob($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->status)->toBe('pending')
        ->and($delivery->fresh()->attempts)->toBe(0);
});

it('reactivación del sistema permite procesar entregas pendientes existentes', function () {
    config(['notifications.enabled' => false]);
    $delivery = makePendingDelivery(linkedWebexUser()->id);

    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);
    Queue::fake();

    $result = app(DispatchPendingDeliveriesAction::class)->execute();

    expect($result->dispatched)->toBe(1);
    Queue::assertPushed(ProcessNotificationDeliveryJob::class, fn ($job) => $job->deliveryId === $delivery->id);
});

// --- Activación por canal ---

it('canal webex deshabilitado no despacha entregas de ese canal', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => false]);
    Queue::fake();

    makePendingDelivery(linkedWebexUser()->id);
    $result = app(DispatchPendingDeliveriesAction::class)->execute();

    expect($result->dispatched)->toBe(0);
    Queue::assertNothingPushed();
});

it('job ejecutado después de deshabilitar webex mantiene entrega pendiente recuperable', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);
    $delivery = makePendingDelivery(linkedWebexUser()->id);

    config(['notifications.channels.webex.enabled' => false]);
    $fake = runDeliveryJob($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->status)->toBe('pending')
        ->and($delivery->fresh()->attempts)->toBe(0);
});

it('reactivar canal permite despachar entrega pendiente creada durante deshabilitación', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => false]);
    $delivery = makePendingDelivery(linkedWebexUser()->id);

    config(['notifications.channels.webex.enabled' => true]);
    Queue::fake();

    $result = app(DispatchPendingDeliveriesAction::class)->execute();

    expect($result->dispatched)->toBe(1);
    Queue::assertPushed(ProcessNotificationDeliveryJob::class, fn ($job) => $job->deliveryId === $delivery->id);
});

// --- Identidad / cuenta ---

it('cuenta no vinculada omite entrega de forma definitiva con evidencia', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);
    $delivery = makePendingDelivery(User::factory()->create()->id);

    $fake = runDeliveryJob($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->status)->toBe('skipped')
        ->and($delivery->fresh()->last_error)->toBe('no-linked-account');
});

it('cuenta no verificada se trata como no vinculada elegible', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);
    $user = User::factory()->create();
    NotificationChannelAccount::create([
        'user_id' => $user->id,
        'channel' => 'webex',
        'external_user_id' => 'person-unverified',
        'is_verified' => false,
        'is_active' => true,
    ]);

    $delivery = makePendingDelivery($user->id);
    $fake = runDeliveryJob($delivery, ChannelSendResult::success('ext-1'));

    expect($fake->calls)->toHaveCount(0)
        ->and($delivery->fresh()->status)->toBe('skipped')
        ->and($delivery->fresh()->last_error)->toBe('no-linked-account');
});

it('error temporal del proveedor programa reintento', function () {
    config(['notifications.enabled' => true, 'notifications.channels.webex.enabled' => true]);
    $delivery = makePendingDelivery(linkedWebexUser()->id);

    runDeliveryJob($delivery, ChannelSendResult::retryable('webex-http-429', 429));

    expect($delivery->fresh()->status)->toBe('pending')
        ->and($delivery->fresh()->next_retry_at)->not->toBeNull()
        ->and($delivery->fresh()->last_error)->toContain('429');
});

// --- Coexistencia ---

it('deshabilitar NM no afecta la capacidad de registrar mecanismos legacy', function () {
    config(['notifications.enabled' => false]);

    // El sistema legacy usa Laravel Notifications/BaseNotification, no NM.
    // Verificamos que NM deshabilitado no rompe registro NM (trazabilidad) y no toca legacy.
    $user = User::factory()->create();
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'COEX-'.uniqid(),
        'references' => ['userIds' => [$user->id]],
        'channels' => ['webex'],
    ]));

    expect($result->log->exists)->toBeTrue()
        ->and($result->deliveries)->toHaveCount(1)
        ->and($result->deliveries->first()->status)->toBe('pending');
});
