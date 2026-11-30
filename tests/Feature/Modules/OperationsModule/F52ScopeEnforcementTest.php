<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OperationsModule\Livewire\TeamPerformanceSummary;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\PersonnelModule\Policies\EmployeePolicy;
use Livewire\Livewire;

function f52ScopeFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-S-A', 'name' => 'Unidad SA', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-S-B', 'name' => 'Unidad SB', 'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F52 SA', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team F52 SB', 'is_active' => true]);
    $empA = Employee::factory()->create(['is_active' => true]);
    $empB = Employee::factory()->create(['is_active' => true]);
    foreach ([[$empA, $unitA], [$empB, $unitB]] as [$emp, $unit]) {
        app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $emp->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01',
        ));
    }
    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $empA->id, 'joined_at' => '2026-01-01', 'is_active' => true]);
    TeamMember::create(['team_id' => $teamB->id, 'employee_id' => $empB->id, 'joined_at' => '2026-01-01', 'is_active' => true]);

    $viewer = User::factory()->create(['is_active' => true]);
    $viewerEmp = Employee::factory()->create(['is_active' => true, 'user_id' => $viewer->id]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $viewerEmp->id, organizationalUnitId: $unitA->id, validFrom: '2026-01-01',
    ));
    UserOrganizationalScope::query()->create([
        'user_id' => $viewer->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);

    return compact('unitA', 'unitB', 'teamA', 'teamB', 'empA', 'empB', 'viewer', 'viewerEmp');
}

it('C6-a: manipulación de teamId en TeamPerformanceSummary no filtra empleados ajenos', function () {
    $f = f52ScopeFixture();

    $component = Livewire::actingAs($f['viewer'])
        ->test(TeamPerformanceSummary::class, ['teamId' => $f['teamA']->id]);

    $component->set('teamId', $f['teamB']->id);

    $ids = array_column($component->viewData('teamPerformance'), 'employee');
    $ids = array_map(fn ($e) => $e['id'], $ids);

    expect($ids)->not->toContain($f['empB']->id);
});

it('C7: permiso de edición no concede lectura global en scopeForUser', function () {
    $f = f52ScopeFixture();

    $editor = User::factory()->create(['is_active' => true]);
    $editor->givePermissionTo('employees.edit.all');

    $query = Employee::query();
    app(EmployeePolicy::class)->scopeForUser($editor, $query);

    expect($query->pluck('id')->all())->toBeEmpty();
});
