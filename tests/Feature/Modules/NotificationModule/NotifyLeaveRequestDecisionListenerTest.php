<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Listeners\Wfm\NotifyLeaveRequestDecisionListener;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\LeaveRequestDecision;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Queue;

function leaveForDecision(Employee $employee, array $overrides = []): LeaveRequest
{
    return LeaveRequest::create(array_merge([
        'employee_id' => $employee->id,
        'type' => 'cuatrimestral',
        'start_time' => now()->addDays(7),
        'end_time' => now()->addDays(9),
        'minutes' => 960,
        'status' => 'pending',
        'reason' => 'Vacaciones',
    ], $overrides));
}

function runDecisionListener(LeaveRequest $leave, string $status, int $decidedBy, ?string $reason = null): void
{
    (new NotifyLeaveRequestDecisionListener(app(RegisterNotificationAction::class)))
        ->handle(new LeaveRequestDecision($leave, $status, $decidedBy, $reason));
}

it('notifica al empleado propietario en aprobación', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = leaveForDecision($employee);

    runDecisionListener($leave, 'approved', 999);

    $log = NotificationLog::firstOrFail();

    expect($log->type)->toBe(NotificationType::LeaveRequestDecision)
        ->and($log->event_key)->toBe("leave-request-decision:{$leave->id}:approved")
        ->and($log->severity)->toBe('info')
        ->and($log->context['status'])->toBe('approved')
        ->and(NotificationLogRecipient::first()->user_id)->toBe($user->id)
        ->and(NotificationLogDelivery::count())->toBe(1);
});

it('notifica al empleado propietario en rechazo', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = leaveForDecision($employee);

    runDecisionListener($leave, 'rejected', 999, 'Sin cobertura');

    $log = NotificationLog::firstOrFail();

    expect($log->event_key)->toBe("leave-request-decision:{$leave->id}:rejected")
        ->and($log->severity)->toBe('warning')
        ->and($log->context['status'])->toBe('rejected')
        ->and($log->context['decision_reason'])->toBe('Sin cobertura')
        ->and(NotificationLogRecipient::first()->user_id)->toBe($user->id);
});

it('no genera destinatarios inválidos cuando el empleado no tiene usuario', function () {
    $employee = Employee::factory()->create(['user_id' => null]);
    $leave = leaveForDecision($employee);

    runDecisionListener($leave, 'approved', 999);

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(0)
        ->and(NotificationLogDelivery::count())->toBe(0);
});

it('es idempotente ante doble procesamiento', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = leaveForDecision($employee);

    runDecisionListener($leave, 'approved', 999);

    expect(fn () => runDecisionListener($leave, 'approved', 999))->toThrow(QueryException::class);
    expect(NotificationLog::count())->toBe(1);
});

it('el listener es encolado con afterCommit y se despacha por evento', function () {
    $listener = app(NotifyLeaveRequestDecisionListener::class);

    expect($listener)->toBeInstanceOf(ShouldQueue::class)
        ->and($listener->afterCommit)->toBeTrue();

    Queue::fake();
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leave = leaveForDecision($employee);

    event(new LeaveRequestDecision($leave, 'approved', 999));

    Queue::assertPushed(CallQueuedListener::class);
});
