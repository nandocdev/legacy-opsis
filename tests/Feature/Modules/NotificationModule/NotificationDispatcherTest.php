<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\DispatchPendingDeliveriesAction;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Shared\Enums\NotificationType;
use Illuminate\Support\Facades\Queue;

function pendingDelivery(int $userId, string $channel = 'webex', array $overrides = []): NotificationLogDelivery
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => 'DSP-'.uniqid(),
        'references' => ['userIds' => [$userId]],
        'channels' => [$channel],
    ]));

    $delivery = $result->deliveries->firstOrFail();

    if ($overrides !== []) {
        $delivery->update($overrides);
    }

    return $delivery->fresh();
}

it('encola pendientes y respeta terminales y programadas', function () {
    Queue::fake();

    $user = User::factory()->create();
    $pending = pendingDelivery($user->id);
    $future = pendingDelivery($user->id, 'webex', ['next_retry_at' => now()->addHour()]);
    $terminal = pendingDelivery($user->id);
    $terminal->update(['status' => 'delivered', 'sent_at' => now()]);
    $sending = pendingDelivery($user->id);
    $sending->update(['status' => 'sending']);

    $result = app(DispatchPendingDeliveriesAction::class)->execute(100);

    expect($result->dispatched)->toBe(1)
        ->and($result->recovered)->toBe(0);

    Queue::assertPushed(ProcessNotificationDeliveryJob::class, 1);
    Queue::assertPushed(ProcessNotificationDeliveryJob::class, fn ($job) => $job->deliveryId === $pending->id);
});

it('recupera envíos abandonados y reprograma', function () {
    Queue::fake();

    $user = User::factory()->create();
    $stale = pendingDelivery($user->id);
    $stale->update(['status' => 'sending']);
    NotificationLogDelivery::where('id', $stale->id)->update(['updated_at' => now()->subHours(2)]);

    $result = app(DispatchPendingDeliveriesAction::class)->execute();

    expect($result->recovered)->toBe(1)
        ->and($result->dispatched)->toBe(1)
        ->and($stale->fresh()->status)->toBe('pending');

    Queue::assertPushed(ProcessNotificationDeliveryJob::class, 1);
});

it('el job declara conexión, cola y unicidad desde la configuración', function () {
    $job = new ProcessNotificationDeliveryJob(123);

    expect($job->tries)->toBe(1)
        ->and($job->timeout)->toBe((int) config('notifications.delivery.job_timeout_seconds'))
        ->and($job->afterCommit)->toBeTrue()
        ->and($job->uniqueId())->toBe('notification-delivery-123')
        ->and($job->connection)->toBe(config('notifications.queue.connection') ?? config('queue.default'))
        ->and($job->queue)->toBe('notifications');
});

it('el comando despacha y reporta', function () {
    Queue::fake();

    $user = User::factory()->create();
    pendingDelivery($user->id);

    $this->artisan('notifications:dispatch-pending', ['--limit' => 10])
        ->expectsOutputToContain('Encoladas: 1.')
        ->assertSuccessful();
});
