<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\Actions\RegisterNotificationAction;
use App\Modules\NotificationModule\Listeners\Operations\NotifyAttendanceIncidentListener;
use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\IncidentType;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Enums\NotificationType;
use App\Modules\OperationsModule\Events\AttendanceIncidentRegistered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;

function makeIncident(Employee $employee): AttendanceIncident
{
    $type = IncidentType::query()->firstOrCreate(
        ['code' => 'LATE'],
        ['name' => 'Tardanza', 'description' => 'Llegada tarde', 'is_active' => true]
    );

    return AttendanceIncident::create([
        'employee_id' => $employee->id,
        'incident_type_id' => $type->id,
        'incident_date' => now()->toDateString(),
        'start_time' => '08:10',
        'end_time' => '08:20',
    ]);
}

function runIncidentListener(AttendanceIncident $incident, string $typeCode = 'LATE'): void
{
    (new NotifyAttendanceIncidentListener(app(RegisterNotificationAction::class)))
        ->handle(new AttendanceIncidentRegistered($incident, $typeCode));
}

it('NTF-025: registra notificación para el empleado afectado', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $incident = makeIncident($employee);

    runIncidentListener($incident);

    $log = NotificationLog::firstOrFail();

    expect($log->type)->toBe(NotificationType::AttendanceIncident)
        ->and($log->event_key)->toBe("attendance-incident-registered:{$incident->id}")
        ->and(NotificationLogRecipient::first()->user_id)->toBe($user->id);
});

it('NTF-025: empleado sin usuario no genera destinatarios inválidos', function () {
    $employee = Employee::factory()->create(['user_id' => null]);
    $incident = makeIncident($employee);

    runIncidentListener($incident);

    expect(NotificationLog::count())->toBe(1)
        ->and(NotificationLogRecipient::count())->toBe(0);
});

it('NTF-025: es idempotente', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $incident = makeIncident($employee);

    runIncidentListener($incident);
    expect(fn () => runIncidentListener($incident))->toThrow(QueryException::class);
    expect(NotificationLog::count())->toBe(1);
});

it('NTF-025: listener es afterCommit y ShouldQueue', function () {
    $listener = app(NotifyAttendanceIncidentListener::class);
    expect($listener)->toBeInstanceOf(ShouldQueue::class)->and($listener->afterCommit)->toBeTrue();
});
