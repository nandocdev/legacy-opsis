<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OperationsModule\Livewire\DailyReport;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Livewire\Livewire;

function f52DailyFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-D-A', 'name' => 'Unidad DA', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-D-B', 'name' => 'Unidad DB', 'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F52 DA', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team F52 DB', 'is_active' => true]);

    $viewerUser = User::factory()->create(['is_active' => true]);
    $viewerEmp = Employee::factory()->create(['is_active' => true, 'user_id' => $viewerUser->id]);
    $empA = Employee::factory()->create(['is_active' => true]);
    $empB = Employee::factory()->create(['is_active' => true]);

    foreach ([[$viewerEmp, $unitA], [$empA, $unitA], [$empB, $unitB]] as [$emp, $unit]) {
        app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $emp->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01',
        ));
    }
    app(AssignEmployeeSupervisorAction::class)->execute(new AssignEmployeeSupervisorDTO(
        employeeId: $empA->id, supervisorEmployeeId: $viewerEmp->id, validFrom: '2026-01-01',
    ));
    foreach ([[$empA, $teamA], [$empB, $teamB]] as [$emp, $team]) {
        TeamMember::create(['team_id' => $team->id, 'employee_id' => $emp->id, 'joined_at' => '2026-01-01', 'is_active' => true]);
    }
    UserOrganizationalScope::query()->create([
        'user_id' => $viewerUser->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);

    return compact('unitA', 'unitB', 'teamA', 'teamB', 'viewerUser', 'viewerEmp', 'empA', 'empB');
}

function f52DailyRows(mixed $component): array
{
    return collect($component->viewData('rows'))->pluck('employee_id')->all();
}

it('Escenario 6: supervisor con scope ve subordinados; equipo ajeno y foco ajeno no filtran datos', function () {
    $f = f52DailyFixture();

    $component = Livewire::actingAs($f['viewerUser'])->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->set('teamId', (string) $f['teamA']->id);

    expect(f52DailyRows($component))->toContain($f['empA']->id)
        ->and(f52DailyRows($component))->not->toContain($f['empB']->id);

    $component->set('teamId', (string) $f['teamB']->id);
    expect(f52DailyRows($component))->toBeEmpty();

    $component->call('focusEmployee', $f['empB']->id, 'ghost');
    expect($component->viewData('operator'))->toBeNull();
});

it('Escenario 11: empleado transferido conserva atribución histórica por fecha del reporte', function () {
    $f = f52DailyFixture();

    app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $f['empA']->id, organizationalUnitId: $f['unitB']->id,
        validFrom: '2026-02-01', reason: 'Traslado F52-D',
    ));
    TeamMember::where('employee_id', $f['empA']->id)->update(['is_active' => false, 'left_at' => '2026-01-31']);
    TeamMember::create(['team_id' => $f['teamB']->id, 'employee_id' => $f['empA']->id, 'joined_at' => '2026-02-01', 'is_active' => true]);

    // Miembro estable que mantiene al equipo A dentro del ámbito operativo visible.
    $steady = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $steady->id, organizationalUnitId: $f['unitA']->id, validFrom: '2026-01-01',
    ));
    TeamMember::create(['team_id' => $f['teamA']->id, 'employee_id' => $steady->id, 'joined_at' => '2026-01-01', 'is_active' => true]);

    $january = Livewire::actingAs($f['viewerUser'])->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->set('date', '2026-01-15')
        ->set('teamId', (string) $f['teamA']->id);
    expect(f52DailyRows($january))->toContain($f['empA']->id);

    $march = Livewire::actingAs($f['viewerUser'])->test(DailyReport::class)
        ->call('switchView', 'coordinator')
        ->set('date', '2026-03-01')
        ->set('teamId', (string) $f['teamA']->id);
    expect(f52DailyRows($march))->not->toContain($f['empA']->id);
});
