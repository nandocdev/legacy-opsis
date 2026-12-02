<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\RegisterNotificationRequest;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Queries\GetNotificationDeliveryMetricsQuery;
use App\Shared\Enums\NotificationType;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

function obsDelivery(int $userId, string $key, array $overrides = []): NotificationLogDelivery
{
    $result = app(RegisterNotificationAction::class)->execute(RegisterNotificationRequest::fromArray([
        'type' => NotificationType::LeaveRequestCreated->value,
        'source_module' => 'wfm',
        'event_type' => 'LeaveRequestCreated',
        'event_key' => $key,
        'references' => ['userIds' => [$userId]],
        'channels' => ['webex'],
    ]));

    $delivery = $result->deliveries->firstOrFail();
    if ($overrides !== []) {
        NotificationLogDelivery::whereKey($delivery->id)->update($overrides);
    }

    return $delivery->fresh();
}

it('calcula métricas agregadas de pendientes, stale, resultados y canales', function () {
    $u = User::factory()->create();
    obsDelivery($u->id, 'OBS-1', ['status' => 'pending']);
    $stale = obsDelivery($u->id, 'OBS-2', ['status' => 'sending']);
    NotificationLogDelivery::whereKey($stale->id)->update(['updated_at' => now()->subHours(2)]);
    obsDelivery($u->id, 'OBS-3', ['status' => 'delivered', 'sent_at' => now()]);
    obsDelivery($u->id, 'OBS-4', ['status' => 'failed', 'last_error' => 'webex-http-400']);
    obsDelivery($u->id, 'OBS-5', ['status' => 'skipped', 'last_error' => 'no-linked-account']);
    obsDelivery($u->id, 'OBS-6', ['status' => 'skipped', 'last_error' => 'some arbitrary sensitive text should not be grouped']);

    $metrics = app(GetNotificationDeliveryMetricsQuery::class)->execute([15, 60]);

    expect($metrics['totals']['pending'])->toBeGreaterThanOrEqual(1)
        ->and($metrics['totals']['sending'])->toBeGreaterThanOrEqual(1)
        ->and($metrics['totals']['delivered'])->toBeGreaterThanOrEqual(1)
        ->and($metrics['totals']['failed'])->toBeGreaterThanOrEqual(1)
        ->and($metrics['totals']['skipped'])->toBeGreaterThanOrEqual(2)
        ->and($metrics['sending']['stale'])->toBeGreaterThanOrEqual(1)
        ->and($metrics['skipped_by_reason']['no-linked-account'])->toBeGreaterThanOrEqual(1)
        ->and($metrics['skipped_by_reason'])->not->toHaveKey('some arbitrary sensitive text should not be grouped');
});

it('registra log estructurado del dispatcher con métricas de ejecución', function () {
    Log::spy();
    Queue::fake();
    $u = User::factory()->create();
    obsDelivery($u->id, 'OBS-LOG-1', ['status' => 'pending']);

    $this->artisan('notifications:dispatch-pending', ['--limit' => 10])->assertSuccessful();

    Log::shouldHaveReceived('info')
        ->withArgs(fn ($message, $context) => $message === 'notification.dispatch.completed'
            && array_key_exists('examined_pending_due', $context)
            && array_key_exists('eligible', $context)
            && array_key_exists('dispatched', $context)
            && array_key_exists('stale_recovered', $context)
            && array_key_exists('duration_ms', $context)
            && $context['outcome'] === 'success')
        ->atLeast()->once();
});

it('calcula edad de pendientes sobre entregas due, no sobre futuras programadas', function () {
    $u = User::factory()->create();
    obsDelivery($u->id, 'OBS-DUE-1', ['status' => 'pending', 'created_at' => now()->subMinutes(90), 'next_retry_at' => null]);
    obsDelivery($u->id, 'OBS-FUT-1', ['status' => 'pending', 'created_at' => now()->subDays(2), 'next_retry_at' => now()->addHour()]);

    $metrics = app(GetNotificationDeliveryMetricsQuery::class)->execute([15, 60]);

    expect($metrics['pending']['max_age_seconds'])->toBeLessThan(2 * 3600)
        ->and($metrics['pending']['over_thresholds'][60])->toBe(1);
});
