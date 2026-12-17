<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\DispatchPendingDeliveriesAction;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Contracts\NotificationChannelInterface;
use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Shared\Enums\NotificationType;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

function a09Delivery(int $userId, string $channel = 'webex', array $overrides = []): NotificationLogDelivery
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'A09-'.uniqid('', true),
        'references' => ['userIds' => [$userId]],
        'channels' => [$channel],
    ]));

    $delivery = $result->deliveries->firstOrFail();
    if ($overrides !== []) {
        $delivery->update($overrides);
    }

    return $delivery->fresh();
}

class A09FakeWebexChannel implements NotificationChannelInterface
{
    public static bool $ok = true;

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
        return self::$ok
            ? ChannelSendResult::success('ext-a09', ['ok' => true])
            : ChannelSendResult::retryable('temporary');
    }
}

function a09FakeChannelRegistry(bool $ok = true): NotificationChannelRegistry
{
    A09FakeWebexChannel::$ok = $ok;
    $registry = new NotificationChannelRegistry;
    $registry->register('webex', A09FakeWebexChannel::class);

    return $registry;
}

it('registra el dispatcher en scheduler cada minuto con withoutOverlapping', function () {
    $events = collect(app(Schedule::class)->events());
    $event = $events->first(fn ($e) => str_contains($e->command ?? '', 'notifications:dispatch-pending'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});

it('A: recupera sending obsoleto a pending sin incrementar attempts y permite redispatch', function () {
    Queue::fake();
    $user = User::factory()->create();
    $delivery = a09Delivery($user->id, 'webex', ['status' => 'sending', 'attempts' => 2]);
    NotificationLogDelivery::whereKey($delivery->id)->update(['updated_at' => now()->subSeconds((int) config('notifications.delivery.processing_timeout_seconds', 900) + 5)]);

    $result = app(DispatchPendingDeliveriesAction::class)->execute(100);
    $fresh = $delivery->fresh();

    expect($result->recovered)->toBe(1)
        ->and($result->dispatched)->toBe(1)
        ->and($fresh->status)->toBe('pending')
        ->and($fresh->attempts)->toBe(2);

    Queue::assertPushed(ProcessNotificationDeliveryJob::class, fn ($job) => $job->deliveryId === $delivery->id);
});

it('A: el claim posterior incrementa attempts conforme al comportamiento actual', function () {
    $user = User::factory()->create();
    $delivery = a09Delivery($user->id, 'webex', ['status' => 'sending', 'attempts' => 2]);
    NotificationLogDelivery::whereKey($delivery->id)->update(['updated_at' => now()->subHours(2)]);

    app(DispatchPendingDeliveriesAction::class)->execute(100);
    expect($delivery->fresh()->attempts)->toBe(2);

    $job = new ProcessNotificationDeliveryJob($delivery->id);
    $job->handle(a09FakeChannelRegistry(true), app(NotificationActivationPolicy::class));

    expect($delivery->fresh()->status)->toBe('delivered')
        ->and($delivery->fresh()->attempts)->toBe(3);
});

it('B: no recupera prematuramente un sending reciente', function () {
    Queue::fake();
    $user = User::factory()->create();
    $delivery = a09Delivery($user->id, 'webex', ['status' => 'sending', 'attempts' => 1]);
    NotificationLogDelivery::whereKey($delivery->id)->update(['updated_at' => now()->subMinutes(2)]);

    $result = app(DispatchPendingDeliveriesAction::class)->execute(100);

    expect($result->recovered)->toBe(0)
        ->and($result->dispatched)->toBe(0)
        ->and($delivery->fresh()->status)->toBe('sending');
    Queue::assertNotPushed(ProcessNotificationDeliveryJob::class);
});

it('C: el claim atómico en DB impide doble procesamiento de la misma delivery', function () {
    $user = User::factory()->create();
    $delivery = a09Delivery($user->id, 'webex', ['status' => 'pending', 'attempts' => 0]);

    $job1 = new ProcessNotificationDeliveryJob($delivery->id);
    $job2 = new ProcessNotificationDeliveryJob($delivery->id);
    $registry = a09FakeChannelRegistry(true);
    $policy = app(NotificationActivationPolicy::class);

    $job1->handle($registry, $policy);
    $freshAfterFirst = $delivery->fresh();
    $job2->handle($registry, $policy);
    $freshAfterSecond = $delivery->fresh();

    expect($freshAfterFirst->status)->toBe('delivered')
        ->and($freshAfterFirst->attempts)->toBe(1)
        ->and($freshAfterSecond->status)->toBe('delivered')
        ->and($freshAfterSecond->attempts)->toBe(1);
});

it('D: dos intentos de claim no incrementan attempts dos veces', function () {
    $user = User::factory()->create();
    $delivery = a09Delivery($user->id, 'webex', ['status' => 'pending', 'attempts' => 0]);

    // Simula contención: primer claim gana, segundo debe fallar por estado ya no pending.
    $first = NotificationLogDelivery::query()->where('id', $delivery->id)->where('status', 'pending')
        ->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'next_retry_at' => null, 'updated_at' => now()]);
    $second = NotificationLogDelivery::query()->where('id', $delivery->id)->where('status', 'pending')
        ->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'next_retry_at' => null, 'updated_at' => now()]);

    expect($first)->toBe(1)
        ->and($second)->toBe(0)
        ->and($delivery->fresh()->attempts)->toBe(1)
        ->and($delivery->fresh()->status)->toBe('sending');
});

it('E: policy deshabilitada mantiene delivery recuperable en pending sin consumir intento', function () {
    config(['notifications.enabled' => false]);
    $user = User::factory()->create();
    $delivery = a09Delivery($user->id, 'webex', ['status' => 'pending', 'attempts' => 1]);

    // Simula delivery ya reclamada (sending) antes de deshabilitar; el job debe liberarla.
    NotificationLogDelivery::whereKey($delivery->id)->update(['status' => 'sending']);
    $job = new ProcessNotificationDeliveryJob($delivery->id);
    $job->handle(a09FakeChannelRegistry(true), app(NotificationActivationPolicy::class));

    $fresh = $delivery->fresh();
    expect($fresh->status)->toBe('pending')
        ->and($fresh->attempts)->toBe(0)
        ->and($fresh->next_retry_at)->toBeNull();

    config(['notifications.enabled' => true]);
});

it('F: no encola prematuramente next_retry_at futuro y sí cuando vence', function () {
    Queue::fake();
    $user = User::factory()->create();
    $delivery = a09Delivery($user->id, 'webex', ['status' => 'pending', 'next_retry_at' => now()->addMinutes(10)]);

    $result = app(DispatchPendingDeliveriesAction::class)->execute(100);
    expect($result->dispatched)->toBe(0);
    Queue::assertNotPushed(ProcessNotificationDeliveryJob::class);

    NotificationLogDelivery::whereKey($delivery->id)->update(['next_retry_at' => now()->subMinute()]);
    $result2 = app(DispatchPendingDeliveriesAction::class)->execute(100);
    expect($result2->dispatched)->toBe(1);
    Queue::assertPushed(ProcessNotificationDeliveryJob::class, fn ($job) => $job->deliveryId === $delivery->id);
});
