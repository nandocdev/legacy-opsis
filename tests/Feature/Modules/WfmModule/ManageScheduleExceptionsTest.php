<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Livewire\ManageScheduleExceptions;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\ScheduleException;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeExceptionFixtures(): array
{
    $user = User::factory()->create();
    $user->assignRole('operator');
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    $reason = AbsenceReasonCode::create([
        'name' => 'PRUEBA', 'short_code' => 'PRB',
        'requires_attachment' => false, 'is_excused' => true, 'color' => '#3b82f6',
    ]);

    return [$user, $employee, $reason];
}

test('exceptions view renders kpis filters and list', function () {
    [$user] = makeExceptionFixtures();

    $this->actingAs($user);

    Livewire::test(ManageScheduleExceptions::class)
        ->assertSee('Excepciones de horario')
        ->assertSee('Registrar excepción')
        ->assertSee('Total en el período');
});

test('supervisor can register a manual exception', function () {
    [$user, $employee, $reason] = makeExceptionFixtures();

    $this->actingAs($user);

    Livewire::test(ManageScheduleExceptions::class)
        ->set('form.employee_id', $employee->id)
        ->set('form.absence_reason_code_id', $reason->id)
        ->set('form.start_at', now()->addDay()->format('Y-m-d\T08:00'))
        ->set('form.end_at', now()->addDay()->format('Y-m-d\T17:00'))
        ->set('form.is_full_day', false)
        ->set('form.remarks', 'Prueba de registro manual')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('schedule_exceptions', [
        'employee_id' => $employee->id,
        'absence_reason_code_id' => $reason->id,
        'remarks' => 'Prueba de registro manual',
    ]);
});

test('linked exceptions cannot be edited from this view', function () {
    [$user, $employee, $reason] = makeExceptionFixtures();

    $leave = LeaveRequest::create([
        'employee_id' => $employee->id, 'type' => 'cuatrimestral',
        'start_time' => now()->addDays(2)->setTime(8, 0), 'end_time' => now()->addDays(2)->setTime(12, 0),
        'minutes' => 240, 'status' => 'approved', 'reason' => 'Permiso origen',
    ]);

    $exception = ScheduleException::create([
        'employee_id' => $employee->id,
        'absence_reason_code_id' => $reason->id,
        'start_at' => now()->addDays(2)->setTime(8, 0),
        'end_at' => now()->addDays(2)->setTime(12, 0),
        'is_full_day' => false,
        'origin_type' => LeaveRequest::class,
        'origin_id' => $leave->id,
    ]);

    $this->actingAs($user);

    Livewire::test(ManageScheduleExceptions::class)
        ->call('edit', $exception->id)
        ->assertSet('showCreateModal', false)
        ->assertSet('selectedExceptionId', null);
});

test('linked exceptions cannot be deleted from this view', function () {
    [$user, $employee, $reason] = makeExceptionFixtures();

    $leave = LeaveRequest::create([
        'employee_id' => $employee->id, 'type' => 'cuatrimestral',
        'start_time' => now()->addDays(3)->setTime(8, 0), 'end_time' => now()->addDays(3)->setTime(12, 0),
        'minutes' => 240, 'status' => 'approved', 'reason' => 'Permiso origen',
    ]);

    $exception = ScheduleException::create([
        'employee_id' => $employee->id,
        'absence_reason_code_id' => $reason->id,
        'start_at' => now()->addDays(3)->setTime(8, 0),
        'end_at' => now()->addDays(3)->setTime(12, 0),
        'is_full_day' => false,
        'origin_type' => LeaveRequest::class,
        'origin_id' => $leave->id,
    ]);

    $this->actingAs($user);

    Livewire::test(ManageScheduleExceptions::class)
        ->call('delete', $exception->id);

    $this->assertDatabaseHas('schedule_exceptions', ['id' => $exception->id]);
});
