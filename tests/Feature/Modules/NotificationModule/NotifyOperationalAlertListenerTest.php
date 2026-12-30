<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Listeners\Operations\NotifyOperationalAlertListener;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\OperationsModule\Alerts\Models\AlertEvent;
use App\Modules\OperationsModule\Alerts\Models\AlertRule;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Enums\NotificationType;
use App\Modules\OperationsModule\Events\AlertTriggered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;

function makeAlertRule(array $overrides = []): AlertRule
{
    return AlertRule::create(array_merge([
        'event_type' => 'agent.no_login',
        'label' => 'Sin login',
        'description' => 'Agente no se conectó',
        'is_enabled' => true,
        'threshold_seconds' => 300,
        'escalation_minutes' => [],
        'escalation_roles' => [],
        'channels' => ['webex'],
        'cooldown_minutes' => 30,
    ], $overrides));
}

function makeAlertEvent(AlertRule $rule, ?Employee $employee = null): AlertEvent
{
    return AlertEvent::create([
        'alert_rule_id' => $rule->id,
        'employee_id' => $employee?->id,
        'source' => 'test',
        'message' => 'Alerta de prueba',
        'level' => 'warning',
        'context' => [],
        'first_triggered_at' => now(),
        'last_triggered_at' => now(),
        'triggered_count' => 1,
    ]);
}

function runAlertListener(AlertEvent $event, AlertRule $rule, array $data = []): void
{
    (new NotifyOperationalAlertListener(app(RegisterNotificationAction::class)))
        ->handle(new AlertTriggered($event, $rule, $data));
}

it('NTF-026: registra notificación para manager del empleado', function () {
    $managerUser = User::factory()->create();
    $manager = Employee::factory()->create(['user_id' => $managerUser->id]);
    $agentUser = User::factory()->create();
    $agent = Employee::factory()->create(['user_id' => $agentUser->id]);
    $agent->forceFill(['parent_id' => $manager->id])->save();

    $rule = makeAlertRule();
    $event = makeAlertEvent($rule, $agent);

    runAlertListener($event, $rule);

    $log = NotificationLog::firstOrFail();

    expect($log->type)->toBe(NotificationType::AgentNoLogin)
        ->and($log->event_key)->toBe("operational-alert-triggered:{$event->id}")
        ->and($log->source_module)->toBe('operations')
        ->and(NotificationLogRecipient::first()->user_id)->toBe($managerUser->id);
});

it('NTF-026: no duplica por mismo AlertEvent (idempotencia)', function () {
    $managerUser = User::factory()->create();
    $manager = Employee::factory()->create(['user_id' => $managerUser->id]);
    $agent = Employee::factory()->create(['user_id' => User::factory()->create()->id]);
    $agent->forceFill(['parent_id' => $manager->id])->save();

    $rule = makeAlertRule();
    $event = makeAlertEvent($rule, $agent);

    runAlertListener($event, $rule);
    expect(fn () => runAlertListener($event, $rule))->toThrow(QueryException::class);
    expect(NotificationLog::count())->toBe(1);
});

it('NTF-026: alerta sin destinatarios resolubles no inventa destinatarios', function () {
    $agent = Employee::factory()->create(['user_id' => User::factory()->create()->id]);
    $rule = makeAlertRule();
    $event = makeAlertEvent($rule, $agent);

    runAlertListener($event, $rule);

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(0);
});

it('NTF-026: listener es afterCommit y ShouldQueue', function () {
    $listener = app(NotifyOperationalAlertListener::class);
    expect($listener)->toBeInstanceOf(ShouldQueue::class)->and($listener->afterCommit)->toBeTrue();
});
