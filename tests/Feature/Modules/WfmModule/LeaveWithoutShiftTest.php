<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\ApproveLeaveRequestAction;
use App\Modules\WfmModule\Livewire\LeaveManagement;
use App\Modules\WfmModule\Livewire\RequestLeave;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Services\ScheduleValidationService;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

function leaveRequesterWithoutShift(): array
{
    $user = User::factory()->create();
    $user->assignRole('operator');
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    return [$user, $employee];
}

test('cuatrimestral full day leave can be requested without an assigned shift', function () {
    [$user, $employee] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    $date = now()->addDays(2)->toDateString();

    Livewire::test(RequestLeave::class, ['type' => 'cuatrimestral'])
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Permiso por motivos personales sin turno asignado')
        ->call('submit')
        ->assertHasNoErrors();

    $leave = LeaveRequest::where('employee_id', $employee->id)->firstOrFail();

    expect($leave->type)->toBe('cuatrimestral')
        ->and($leave->status)->toBe('pending')
        ->and($leave->minutes)->toBe(480)
        ->and($leave->start_time->toDateString())->toBe($date)
        ->and($leave->start_time->format('H:i:s'))->toBe('00:00:00')
        ->and($leave->end_time->format('H:i:s'))->toBe('23:59:59');
});

test('compensatory full day leave can be requested without an assigned shift', function () {
    [$user, $employee] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    $date = now()->addDays(2)->toDateString();

    Livewire::test(RequestLeave::class, ['type' => 'compensatory'])
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Día compensatorio sin turno asignado')
        ->call('submit')
        ->assertHasNoErrors();

    $leave = LeaveRequest::where('employee_id', $employee->id)->firstOrFail();

    expect($leave->type)->toBe('compensatory')
        ->and($leave->minutes)->toBe(480);
});

test('compensatory full day leave can also be created from leave management without a shift', function () {
    [$user, $employee] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    Livewire::test(LeaveManagement::class)
        ->set('form.type', 'compensatory')
        ->set('form.date', now()->addDays(3)->toDateString())
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Compensación de horas extra sin turno asignado')
        ->call('submitCreate')
        ->assertHasNoErrors();

    expect(LeaveRequest::where('employee_id', $employee->id)->count())->toBe(1);
});

test('a full day leave without shift consumes the quarterly balance', function () {
    [$user] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    $date = now()->addDays(2)->toDateString();

    Livewire::test(RequestLeave::class, ['type' => 'cuatrimestral'])
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Primer permiso cuatrimestral sin turno')
        ->call('submit')
        ->assertHasNoErrors();

    Livewire::test(RequestLeave::class, ['type' => 'cuatrimestral'])
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Segundo permiso cuatrimestral sin turno')
        ->call('submit')
        ->assertHasErrors(['general']);
});

test('an approved leave without shift does not conflict with a shift assigned later', function () {
    AbsenceReasonCode::create([
        'name' => 'PERMISO X ARTÍCULO',
        'short_code' => 'P',
        'color' => '#3b82f6',
    ]);

    [$user, $employee] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    $date = now()->addDays(2)->toDateString();

    Livewire::test(RequestLeave::class, ['type' => 'cuatrimestral'])
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Permiso aprobado antes de asignar el turno')
        ->call('submit')
        ->assertHasNoErrors();

    $leave = LeaveRequest::where('employee_id', $employee->id)->firstOrFail();
    app(ApproveLeaveRequestAction::class)->execute($leave->id, $user->id, $user->id);

    $exception = ScheduleException::where('origin_type', LeaveRequest::class)
        ->where('origin_id', $leave->id)
        ->firstOrFail();

    expect((bool) $exception->is_full_day)->toBeTrue()
        ->and($exception->start_at->format('H:i:s'))->toBe('00:00:00')
        ->and($exception->end_at->format('H:i:s'))->toBe('23:59:59');

    // El turno se asigna con posterioridad al permiso aprobado.
    $monday = Carbon::parse($date)->startOfWeek();
    $week = WeeklySchedule::create([
        'week_start_date' => $monday->toDateString(),
        'week_end_date' => $monday->copy()->addDays(6)->toDateString(),
        'status' => 'published',
    ]);
    $schedule = Schedule::create([
        'name' => 'Turno asignado después',
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
        'total_minutes' => 480,
    ]);
    WeeklyScheduleAssignment::create([
        'weekly_schedule_id' => $week->id,
        'employee_id' => $employee->id,
        'day_of_week' => Carbon::parse($date)->dayOfWeekIso,
        'schedule_id' => $schedule->id,
        'start_time' => '08:00:00',
        'end_time' => '16:00:00',
    ]);

    $types = collect(app(ScheduleValidationService::class)->detectScheduleConflicts($date))
        ->pluck('type')
        ->all();

    expect($types)->not->toContain('shift_exception_collision')
        ->and($types)->toContain('shift_exception_covered');
});

test('the request is only created after the user confirms it', function () {
    [$user, $employee] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    $date = now()->addDays(2)->toDateString();

    Livewire::test(RequestLeave::class, ['type' => 'cuatrimestral'])
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Permiso con confirmación explícita')
        ->call('requestConfirmation')
        ->assertSet('showConfirmation', true)
        ->assertSee('Se está solicitando un permiso cuatrimestral de 8 horas para el día '.Carbon::parse($date)->format('d/m/Y'));

    expect(LeaveRequest::where('employee_id', $employee->id)->count())->toBe(0);

    Livewire::test(RequestLeave::class, ['type' => 'cuatrimestral'])
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Permiso con confirmación explícita')
        ->call('requestConfirmation')
        ->call('submit')
        ->assertHasNoErrors();

    expect(LeaveRequest::where('employee_id', $employee->id)->count())->toBe(1);
});

test('the confirmation can be cancelled without creating anything', function () {
    [$user, $employee] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    Livewire::test(RequestLeave::class, ['type' => 'cuatrimestral'])
        ->set('form.date', now()->addDays(2)->toDateString())
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Permiso cancelado antes de confirmar')
        ->call('requestConfirmation')
        ->assertSet('showConfirmation', true)
        ->call('cancelSubmission')
        ->assertSet('showConfirmation', false);

    expect(LeaveRequest::where('employee_id', $employee->id)->count())->toBe(0);
});

test('the confirmation shows the requested hours of a partial compensatory leave', function () {
    [$user] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    $date = now()->addDays(2)->toDateString();

    Livewire::test(RequestLeave::class, ['type' => 'compensatory'])
        ->set('form.date', $date)
        ->set('form.startTime', '10:00')
        ->set('form.endTime', '12:00')
        ->set('form.reason', 'Permiso compensatorio de dos horas')
        ->call('requestConfirmation')
        ->assertSet('showConfirmation', true)
        ->assertSee('Se está solicitando un permiso compensatorio de 2 horas para el día '.Carbon::parse($date)->format('d/m/Y'));
});

test('leave management also asks for confirmation before creating the request', function () {
    [$user, $employee] = leaveRequesterWithoutShift();
    $this->actingAs($user);

    $date = now()->addDays(3)->toDateString();

    Livewire::test(LeaveManagement::class)
        ->set('form.type', 'compensatory')
        ->set('form.date', $date)
        ->set('form.isFullDay', true)
        ->set('form.reason', 'Compensación con confirmación')
        ->call('requestConfirmation')
        ->assertSet('showConfirmation', true)
        ->assertSee('Se está solicitando un permiso compensatorio de 8 horas para el día '.Carbon::parse($date)->format('d/m/Y'));

    expect(LeaveRequest::where('employee_id', $employee->id)->count())->toBe(0);
});
