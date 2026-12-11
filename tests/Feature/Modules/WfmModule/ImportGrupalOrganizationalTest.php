<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\AssignTeamWeeklyScheduleAction;
use App\Modules\WfmModule\Actions\ImportTeamWeeklyScheduleAction;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Models\WeeklyTeamAssignment;

it('FIX-IMPORT-GRUPAL: CSV con centro crea asignaciones grupales por unidad organizacional sin team legacy', function () {
    Permission::firstOrCreate(['name' => 'schedules.manage', 'guard_name' => 'web']);

    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'FIX-CENTRO-01',
        'name' => 'Centro Fix 01',
        'type' => 'unit',
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $user->givePermissionTo('schedules.manage');
    $user->givePermissionTo('schedules.view_all');

    // Empleado SIN team legacy, solo adscripción organizacional.
    $employee = Employee::factory()->create([
        'username' => 'fixcentro01',
        'email' => 'fixcentro01@test.com',
        'team_id' => null,
        'is_active' => true,
    ]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unit->id,
        validFrom: now()->toDateString(),
    ));

    $week = WeeklySchedule::create([
        'week_start_date' => now()->startOfWeek()->toDateString(),
        'week_end_date' => now()->endOfWeek()->toDateString(),
        'status' => 'draft',
    ]);
    $schedule = Schedule::create([
        'name' => 'Turno Fix Grupal',
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'total_minutes' => 540,
        'lunch_minutes' => 45,
        'break_minutes' => 15,
        'allowed_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
    ]);

    $this->actingAs($user);

    app(ImportTeamWeeklyScheduleAction::class)->execute($week->id, 0, [1, 2], [
        [
            'usuario' => 'fixcentro01',
            'centro' => 'FIX-CENTRO-01',
            'jornada' => 'Turno Fix Grupal',
            'entrada' => '08:00',
            'salida' => '17:00',
            'ini_almuerzo' => '12:00',
            'fin_almuerzo' => '12:45',
            'ini_descanso' => '15:00',
            'fin_descanso' => '15:15',
        ],
    ]);

    // Individual: 2 días.
    expect(WeeklyScheduleAssignment::where('weekly_schedule_id', $week->id)
        ->where('employee_id', $employee->id)->count())->toBe(2);

    // Grupal: filas por unidad organizacional (no vacías).
    $unitRows = WeeklyTeamAssignment::where('weekly_schedule_id', $week->id)
        ->where('organizational_unit_id', $unit->id)
        ->get();
    expect($unitRows)->toHaveCount(2);
    expect($unitRows->first()->schedule_id)->toBe($schedule->id);
});

it('FIX-IMPORT-GRUPAL: sin centro en CSV usa adscripción vigente del empleado', function () {
    Permission::firstOrCreate(['name' => 'schedules.manage', 'guard_name' => 'web']);

    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'FIX-ADSC-01',
        'name' => 'Centro Adscripción 01',
        'type' => 'unit',
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $user->givePermissionTo('schedules.manage');
    $user->givePermissionTo('schedules.view_all');

    $employee = Employee::factory()->create([
        'username' => 'fixadsc01',
        'email' => 'fixadsc01@test.com',
        'team_id' => null,
        'is_active' => true,
    ]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unit->id,
        validFrom: now()->toDateString(),
    ));

    $week = WeeklySchedule::create([
        'week_start_date' => now()->startOfWeek()->toDateString(),
        'week_end_date' => now()->endOfWeek()->toDateString(),
        'status' => 'draft',
    ]);
    Schedule::create([
        'name' => 'Turno Fix Adsc',
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'total_minutes' => 540,
        'lunch_minutes' => 45,
        'break_minutes' => 15,
        'allowed_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
    ]);

    $this->actingAs($user);

    app(ImportTeamWeeklyScheduleAction::class)->execute($week->id, 0, [1], [
        [
            'usuario' => 'fixadsc01',
            'centro' => '',
            'jornada' => 'Turno Fix Adsc',
            'entrada' => '08:00',
            'salida' => '17:00',
            'ini_almuerzo' => '12:00',
            'fin_almuerzo' => '12:45',
            'ini_descanso' => '15:00',
            'fin_descanso' => '15:15',
        ],
    ]);

    expect(WeeklyTeamAssignment::where('weekly_schedule_id', $week->id)
        ->where('organizational_unit_id', $unit->id)->count())->toBe(1);
});

it('FIX-IMPORT-GRUPAL: executeForUnit asigna a miembros de la unidad sin team legacy', function () {
    Permission::firstOrCreate(['name' => 'schedules.manage', 'guard_name' => 'web']);

    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'FIX-UNIT-01',
        'name' => 'Unidad Fix 01',
        'type' => 'unit',
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $user->givePermissionTo('schedules.manage');
    $user->givePermissionTo('schedules.view_all');

    $employee = Employee::factory()->create(['team_id' => null, 'is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unit->id,
        validFrom: now()->toDateString(),
    ));

    $week = WeeklySchedule::create([
        'week_start_date' => now()->startOfWeek()->toDateString(),
        'week_end_date' => now()->endOfWeek()->toDateString(),
        'status' => 'draft',
    ]);
    $schedule = Schedule::create([
        'name' => 'Turno Fix Unit',
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'total_minutes' => 540,
        'lunch_minutes' => 45,
        'break_minutes' => 15,
        'allowed_days' => [1, 2, 3, 4, 5],
        'is_active' => true,
    ]);

    $this->actingAs($user);

    app(AssignTeamWeeklyScheduleAction::class)->executeForUnit($week->id, $unit->id, $schedule->id);

    expect(WeeklyTeamAssignment::where('weekly_schedule_id', $week->id)
        ->where('organizational_unit_id', $unit->id)->count())->toBe(5);
    expect(WeeklyScheduleAssignment::where('weekly_schedule_id', $week->id)
        ->where('employee_id', $employee->id)->count())->toBe(5);
});
