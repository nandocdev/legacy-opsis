<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\DispatchPendingDeliveriesAction;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;
use App\Modules\NotificationModule\Jobs\ProcessNotificationDeliveryJob;
use App\Modules\NotificationModule\Listeners\Wfm\NotifyLeaveRequestCreatedListener;
use App\Modules\NotificationModule\Models\NotificationChannelAccount;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\NotificationModule\Services\NotificationActivationPolicy;
use App\Modules\NotificationModule\Services\NotificationChannelRegistry;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Actions\CreateLeaveRequestAction;
use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Shared\Enums\NotificationType;
use App\Modules\WfmModule\Events\LeaveRequestCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeNotificationChannel;

function leaveRequestFor(Employee $employee, array $overrides = []): LeaveRequest
{
    return LeaveRequest::create(array_merge([
        'employee_id' => $employee->id,
        'type' => 'cuatrimestral',
        'start_time' => now()->addDays(7),
        'end_time' => now()->addDays(9),
        'minutes' => 960,
        'status' => 'pending',
        'reason' => 'Vacaciones programadas',
    ], $overrides));
}

function requesterWithManager(): array
{
    $managerUser = User::factory()->create();
    $manager = Employee::factory()->create(['user_id' => $managerUser->id]);
    $employee = Employee::factory()->create(['user_id' => User::factory()->create()->id]);
    $employee->forceFill(['parent_id' => $manager->id])->save();

    return [$employee, $managerUser];
}

function runLeaveListener(LeaveRequest $leave, int $requestedBy): void
{
    (new NotifyLeaveRequestCreatedListener(app(RegisterNotificationAction::class)))
        ->handle(new LeaveRequestCreated($leave, $requestedBy));
}

it('registra la notificación al responsable real (manager)', function () {
    [$employee, $managerUser] = requesterWithManager();
    $leave = leaveRequestFor($employee);

    runLeaveListener($leave, $employee->user_id);

    $log = NotificationLog::firstOrFail();

    expect($log->type)->toBe(NotificationType::LeaveRequestCreated)
        ->and($log->event_key)->toBe("leave-request-created:{$leave->id}")
        ->and($log->severity)->toBe('info')
        ->and($log->source_module)->toBe('wfm')
        ->and($log->context['leave_request_id'])->toBe($leave->id)
        ->and($log->context['employee_name'])->toContain($employee->first_name)
        ->and($log->context)->not->toHaveKey('reason')
        ->and(NotificationLogRecipient::count())->toBe(1)
        ->and(NotificationLogRecipient::first()->user_id)->toBe($managerUser->id)
        ->and(NotificationLogDelivery::count())->toBe(1)
        ->and(NotificationLogDelivery::first()->channel)->toBe('webex')
        ->and(NotificationLogDelivery::first()->status)->toBe('pending');
});

it('usa al supervisor del equipo cuando no hay manager', function () {
    $supervisor = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisor->id]);
    $employee = Employee::factory()->create(['user_id' => User::factory()->create()->id, 'team_id' => $team->id]);
    $leave = leaveRequestFor($employee);

    runLeaveListener($leave, $employee->user_id);

    expect(NotificationLogRecipient::count())->toBe(1)
        ->and(NotificationLogRecipient::first()->user_id)->toBe($supervisor->id);
});

it('registra el log sin destinatarios cuando no hay responsable', function () {
    $employee = Employee::factory()->create(['user_id' => User::factory()->create()->id]);
    $leave = leaveRequestFor($employee);

    runLeaveListener($leave, $employee->user_id);

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(0)
        ->and(NotificationLogDelivery::count())->toBe(0);
});

it('es idempotente ante doble procesamiento', function () {
    [$employee] = requesterWithManager();
    $leave = leaveRequestFor($employee);
    $event = new LeaveRequestCreated($leave, $employee->user_id);

    (new NotifyLeaveRequestCreatedListener(app(RegisterNotificationAction::class)))->handle($event);

    expect(fn () => (new NotifyLeaveRequestCreatedListener(app(RegisterNotificationAction::class)))->handle($event))
        ->toThrow(QueryException::class);

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(1)
        ->and(NotificationLogDelivery::count())->toBe(1);
});

it('falla explícitamente si la solicitud ya no existe', function () {
    [$employee] = requesterWithManager();
    $leave = leaveRequestFor($employee);
    $event = new LeaveRequestCreated($leave, $employee->user_id);

    $leave->delete();

    expect(fn () => (new NotifyLeaveRequestCreatedListener(app(RegisterNotificationAction::class)))->handle($event))
        ->toThrow(ModelNotFoundException::class);

    expect(NotificationLog::count())->toBe(0);
});

it('el listener es encolado con afterCommit y se despacha por evento', function () {
    $listener = app(NotifyLeaveRequestCreatedListener::class);

    expect($listener)->toBeInstanceOf(ShouldQueue::class)
        ->and($listener->afterCommit)->toBeTrue();

    Queue::fake();

    [$employee] = requesterWithManager();
    $leave = leaveRequestFor($employee);

    event(new LeaveRequestCreated($leave, $employee->user_id));

    Queue::assertPushed(CallQueuedListener::class);
});

it('integra verticalmente hasta delivered con Webex simulado', function () {
    [$employee, $managerUser] = requesterWithManager();

    NotificationChannelAccount::create([
        'user_id' => $managerUser->id, 'channel' => 'webex',
        'external_user_id' => 'person-mgr', 'external_email' => 'mgr@example.test',
        'is_verified' => true, 'is_active' => true, 'linked_at' => now(),
    ]);

    $fake = new FakeNotificationChannel(ChannelSendResult::success('ext-lr'));
    $registry = new NotificationChannelRegistry;
    $registry->register('webex', FakeNotificationChannel::class);
    app()->instance(NotificationChannelRegistry::class, $registry);
    app()->instance(FakeNotificationChannel::class, $fake);

    $created = app(CreateLeaveRequestAction::class)->execute(new CreateLeaveRequestDTO(
        employeeId: $employee->id,
        type: 'cuatrimestral',
        startTime: now()->addDays(7),
        endTime: now()->addDays(9),
        minutes: 120,
        reason: 'Vacaciones programadas',
    ), $employee->user_id);

    runLeaveListener($created, $employee->user_id);

    $dispatched = app(DispatchPendingDeliveriesAction::class)->execute();
    expect($dispatched->dispatched)->toBe(1);

    // afterCommit del Job se difiere en tests transaccionales; ejecutar handle explícito.
    (new ProcessNotificationDeliveryJob(NotificationLogDelivery::firstOrFail()->id))
        ->handle(app(NotificationChannelRegistry::class), app(NotificationActivationPolicy::class));

    $delivery = NotificationLogDelivery::firstOrFail();

    expect($delivery->status)->toBe('delivered')
        ->and($delivery->external_message_id)->toBe('ext-lr')
        ->and($fake->calls[0]->externalUserId)->toBe('person-mgr');
});
