<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\ImportTeamWeeklyScheduleAction;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Illuminate\Support\Carbon;

function makeImportRow(string $usuario, string $jornada = 'Turno Flow'): array
{
    return [
        'usuario' => $usuario,
        'centro' => '',
        'jornada' => $jornada,
        'entrada' => '08:00',
        'salida' => '17:00',
        'ini_almuerzo' => '12:00',
        'fin_almuerzo' => '12:45',
        'ini_descanso' => '15:00',
        'fin_descanso' => '15:15',
    ];
}

function makeFlowWeek(string $status = 'draft'): WeeklySchedule
{
    return WeeklySchedule::create([
        'week_start_date' => now()->startOfWeek()->toDateString(),
        'week_end_date' => now()->endOfWeek()->toDateString(),
        'status' => $status,
    ]);
}

function makeFlowSchedule(string $name = 'Turno Flow'): Schedule
{
    return Schedule::create([
        'name' => $name,
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'total_minutes' => 540,
        'lunch_minutes' => 45,
        'break_minutes' => 15,
        'allowed_days' => [1, 2, 3, 4, 5, 6, 7],
        'is_active' => true,
    ]);
}

function makeFlowEmployee(string $username, int $unitId): Employee
{
    $employee = Employee::factory()->create([
        'username' => $username,
        'email' => $username.'@test.com',
        'team_id' => null,
        'is_active' => true,
    ]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unitId,
        validFrom: now()->toDateString(),
    ));

    return $employee;
}

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'schedules.manage', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'schedules.view_all', 'guard_name' => 'web']);

    $this->flowUnit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'FLOW-U1',
        'name' => 'Unidad Flow',
        'type' => 'unit',
    ]));

    $this->flowUser = User::factory()->create(['is_active' => true]);
    $this->flowUser->givePermissionTo('schedules.manage');
    $this->flowUser->givePermissionTo('schedules.view_all');
    $this->actingAs($this->flowUser);

    makeFlowSchedule();
    $this->flowWeek = makeFlowWeek();
});

it('FLOW-1: N colaboradores por 1 día generan N asignaciones con horarios y pausas preservados', function () {
    $usernames = ['flow01', 'flow02', 'flow03', 'flow04'];
    foreach ($usernames as $u) {
        makeFlowEmployee($u, $this->flowUnit->id);
    }

    $result = app(ImportTeamWeeklyScheduleAction::class)->execute(
        $this->flowWeek->id, 0, [1], array_map(fn ($u) => makeImportRow($u), $usernames)
    );

    expect($result->created)->toBe(4)
        ->and($result->updated)->toBe(0)
        ->and($result->skipped)->toBe([])
        ->and($result->verifiedAssignments)->toBe(4)
        ->and($result->verifiedEmployees)->toBe(4)
        ->and($result->isFullyVerified())->toBeTrue();

    $first = WeeklyScheduleAssignment::where('weekly_schedule_id', $this->flowWeek->id)->first();
    $fmt = fn ($v) => Carbon::parse((string) $v)->format('H:i');
    expect($fmt($first->start_time))->toBe('08:00')
        ->and($fmt($first->end_time))->toBe('17:00')
        ->and($fmt($first->lunch_start_time))->toBe('12:00')
        ->and($fmt($first->lunch_end_time))->toBe('12:45')
        ->and($fmt($first->break_start_time))->toBe('15:00')
        ->and($fmt($first->break_end_time))->toBe('15:15');
});

it('FLOW-2: N colaboradores por 7 días generan N×7 asignaciones (escala del caso 67×7=469)', function () {
    $usernames = ['flowm01', 'flowm02', 'flowm03', 'flowm04'];
    foreach ($usernames as $u) {
        makeFlowEmployee($u, $this->flowUnit->id);
    }

    $result = app(ImportTeamWeeklyScheduleAction::class)->execute(
        $this->flowWeek->id, 0, [1, 2, 3, 4, 5, 6, 7], array_map(fn ($u) => makeImportRow($u), $usernames)
    );

    expect($result->appliedRows())->toBe(28)
        ->and($result->verifiedAssignments)->toBe(28)
        ->and($result->isFullyVerified())->toBeTrue();
});

it('FLOW-3: usuarios inexistentes se reportan como omitidos sin bloquear a los existentes', function () {
    makeFlowEmployee('flowok01', $this->flowUnit->id);

    $result = app(ImportTeamWeeklyScheduleAction::class)->execute($this->flowWeek->id, 0, [1], [
        makeImportRow('flowok01'),
        makeImportRow('fantasma99'),
    ]);

    expect($result->created)->toBe(1)
        ->and($result->skipped)->toHaveCount(1)
        ->and($result->skipped[0]['usuario'])->toBe('fantasma99')
        ->and($result->verifiedAssignments)->toBe(1);
});

it('FLOW-4: reimportar no duplica (segunda corrida actualiza, conteo estable)', function () {
    makeFlowEmployee('flowdup01', $this->flowUnit->id);

    $first = app(ImportTeamWeeklyScheduleAction::class)->execute($this->flowWeek->id, 0, [1, 2], [makeImportRow('flowdup01')]);
    $second = app(ImportTeamWeeklyScheduleAction::class)->execute($this->flowWeek->id, 0, [1, 2], [makeImportRow('flowdup01')]);

    expect($first->created)->toBe(2)
        ->and($second->created)->toBe(0)
        ->and($second->updated)->toBe(2)
        ->and(WeeklyScheduleAssignment::withoutGlobalScopes()->where('weekly_schedule_id', $this->flowWeek->id)->count())->toBe(2);
});

it('FLOW-5: sin coincidencias hay excepción y rollback total (0 persistidas)', function () {
    try {
        app(ImportTeamWeeklyScheduleAction::class)->execute($this->flowWeek->id, 0, [1], [makeImportRow('nadie00')]);
        expect(false)->toBeTrue('Debió lanzar excepción.');
    } catch (Exception $e) {
        expect($e->getMessage())->toContain('No se encontraron empleados');
    }

    expect(WeeklyScheduleAssignment::withoutGlobalScopes()->where('weekly_schedule_id', $this->flowWeek->id)->count())->toBe(0);
});

it('FLOW-6: importar en semana publicada persiste asignaciones (el estado no bloquea)', function () {
    makeFlowEmployee('flowpub01', $this->flowUnit->id);
    $published = makeFlowWeek('published');

    $result = app(ImportTeamWeeklyScheduleAction::class)->execute($published->id, 0, [1, 2, 3], [makeImportRow('flowpub01')]);

    expect($result->appliedRows())->toBe(3)
        ->and($result->verifiedAssignments)->toBe(3)
        ->and($result->isFullyVerified())->toBeTrue();
});

it('FLOW-7: días no seleccionados no se modifican', function () {
    makeFlowEmployee('flowday01', $this->flowUnit->id);

    app(ImportTeamWeeklyScheduleAction::class)->execute($this->flowWeek->id, 0, [1], [makeImportRow('flowday01')]);

    expect(WeeklyScheduleAssignment::withoutGlobalScopes()
        ->where('weekly_schedule_id', $this->flowWeek->id)
        ->where('day_of_week', 2)->count())->toBe(0);
});

it('FLOW-8: resolveUnitCodesForUsernames resuelve centro dinámico por username, correo y prefijo', function () {
    makeFlowEmployee('flowdyn01', $this->flowUnit->id);
    makeFlowEmployee('flowdyn02', $this->flowUnit->id);
    // Sin adscripción: no resuelve.
    Employee::factory()->create(['username' => 'flowsin01', 'email' => 'flowsin01@test.com', 'team_id' => null, 'is_active' => true]);

    $map = app(ImportTeamWeeklyScheduleAction::class)->resolveUnitCodesForUsernames([
        'flowdyn01', 'FLOWDYN02', 'flowdyn01@test.com', 'desconocido99',
    ]);

    expect($map['flowdyn01'])->toBe('FLOW-U1')
        ->and($map['flowdyn02'])->toBe('FLOW-U1')
        ->and($map['flowdyn01@test.com'])->toBe('FLOW-U1')
        ->and($map)->not->toHaveKey('desconocido99')
        ->and($map)->not->toHaveKey('flowsin01');
});
