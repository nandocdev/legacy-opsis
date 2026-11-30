<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Actions\MapCiscoTeamToOrganizationalUnitAction;
use App\Modules\ConnectModule\Actions\SyncCiscoTeamsWithOrganizationalUnitsAction;
use App\Modules\ConnectModule\Models\ConnectOrganizationalUnitMapping;
use App\Modules\CoreModule\Actions\GrantOrganizationalScopeAction;
use App\Modules\CoreModule\DTOs\GrantOrganizationalScopeDTO;
use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Policies\EmployeePolicy;
use App\Modules\ReportingModule\Policies\ReportPolicy;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Contracts\Organization\PositionCatalogQueryInterface;
use App\Shared\Infrastructure\Cisco\CiscoFinesseClient;

it('siembra permisos granulares de scopes y aplica EmployeePolicy::scopeForUser con scopes y supervision', function () {
    expect(Permission::where('name', 'organizational_scopes.viewAny')->exists())->toBeTrue()
        ->and(Permission::where('name', 'organizational_scopes.manage')->exists())->toBeTrue();

    $createUnit = app(CreateOrganizationalUnitAction::class);
    $unitA = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P4-U1',
        'name' => 'Unidad P4 A',
        'type' => 'unit',
    ]));
    $unitB = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P4-U2',
        'name' => 'Unidad P4 B',
        'type' => 'unit',
    ]));

    $managerUser = User::factory()->create(['is_active' => true]);
    $managerEmp = Employee::factory()->create(['user_id' => $managerUser->id, 'is_active' => true]);
    $empA = Employee::factory()->create(['is_active' => true]);
    $empB = Employee::factory()->create(['is_active' => true]);
    $subordinate = Employee::factory()->create(['is_active' => true]);

    $assignUnit = app(AssignEmployeeToOrganizationalUnitAction::class);
    $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $empA->id,
        'organizational_unit_id' => $unitA->id,
        'valid_from' => '2026-01-01',
    ]));
    $assignUnit->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $empB->id,
        'organizational_unit_id' => $unitB->id,
        'valid_from' => '2026-01-01',
    ]));

    app(AssignEmployeeSupervisorAction::class)->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $subordinate->id,
        'supervisor_employee_id' => $managerEmp->id,
        'valid_from' => '2026-01-01',
    ]));

    app(GrantOrganizationalScopeAction::class)->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $managerUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]));

    $ids = app(EmployeePolicy::class)
        ->scopeForUser($managerUser, Employee::query())
        ->pluck('id')
        ->all();

    expect($ids)->toContain($managerEmp->id, $empA->id, $subordinate->id)
        ->not->toContain($empB->id);
});

it('resuelve empleados visibles en WfmModule y unidades en ReportingModule respetando scopes', function () {
    $createUnit = app(CreateOrganizationalUnitAction::class);
    $unitA = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P4-WFM-A',
        'name' => 'Unidad WFM A',
        'type' => 'unit',
    ]));
    $unitB = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P4-WFM-B',
        'name' => 'Unidad WFM B',
        'type' => 'unit',
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $empA = Employee::factory()->create(['is_active' => true]);
    $empB = Employee::factory()->create(['is_active' => true]);

    $assign = app(AssignEmployeeToOrganizationalUnitAction::class);
    $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $empA->id,
        'organizational_unit_id' => $unitA->id,
        'valid_from' => '2026-01-01',
    ]));
    $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $empB->id,
        'organizational_unit_id' => $unitB->id,
        'valid_from' => '2026-01-01',
    ]));

    app(GrantOrganizationalScopeAction::class)->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $user->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]));

    $visibleWfm = app(WfmOrganizationalScopeService::class)->resolveVisibleEmployeeIds($user->id);
    expect($visibleWfm)->toBe([$empA->id]);

    $reportPolicy = app(ReportPolicy::class);
    expect($reportPolicy->canAccessUnit($user, $unitA->id))->toBeTrue()
        ->and($reportPolicy->canAccessUnit($user, $unitB->id))->toBeFalse();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    expect($reportPolicy->canAccessUnit($admin, $unitB->id))->toBeTrue();

    expect(app(PositionCatalogQueryInterface::class)->getAll(false))->toBeArray();
});

it('sincroniza equipos Cisco en ConnectModule de forma idempotente sin reactivar ni alterar asignaciones', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P4-CSC-1',
        'name' => 'Unidad Cisco P4',
        'type' => 'operational_team',
    ]));

    $emp = Employee::factory()->create(['is_active' => true]);
    $sup = Employee::factory()->create(['is_active' => true]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $emp->id,
        'organizational_unit_id' => $unit->id,
        'valid_from' => '2026-01-01',
    ]));
    app(AssignEmployeeSupervisorAction::class)->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $emp->id,
        'supervisor_employee_id' => $sup->id,
        'valid_from' => '2026-01-01',
    ]));

    $mockClient = Mockery::mock(CiscoFinesseClient::class);
    $mockClient->shouldReceive('getTeams')->andReturn([
        ['id' => '901', 'name' => 'Cisco Alpha'],
        ['id' => '902', 'name' => 'Cisco Beta'],
    ]);

    $sync = new SyncCiscoTeamsWithOrganizationalUnitsAction(
        $mockClient,
        app(OrganizationalUnitLookupInterface::class)
    );

    $first = $sync->execute();
    expect($first['total'])->toBe(2)
        ->and($first['unmapped'])->toBe(2);

    $mapping = ConnectOrganizationalUnitMapping::where('external_team_id', '901')->firstOrFail();
    app(MapCiscoTeamToOrganizationalUnitAction::class)->execute($mapping->id, $unit->id);

    // Re-sincronización idempotente
    $second = $sync->execute();
    expect($second['synced'])->toBe(1)
        ->and($second['unmapped'])->toBe(1)
        ->and(ConnectOrganizationalUnitMapping::where('external_team_id', '901')->count())->toBe(1);

    // Desactivar unidad sin empleados (quitamos asignación) no es reactivada por Cisco
    $unit2 = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P4-CSC-2',
        'name' => 'Unidad Cisco Inactiva',
        'type' => 'operational_team',
    ]));
    $mapping2 = ConnectOrganizationalUnitMapping::where('external_team_id', '902')->firstOrFail();
    app(MapCiscoTeamToOrganizationalUnitAction::class)->execute($mapping2->id, $unit2->id);
    app(DeactivateOrganizationalUnitAction::class)->execute($unit2->id);

    $sync->execute();
    expect($unit2->fresh()?->is_active)->toBeFalse()
        ->and($mapping2->fresh()?->sync_status)->toBe('unit_inactive');

    // No alteró asignación ni supervisión del empleado
    expect(app(EmployeeOrganizationalAssignmentQueryInterface::class)->getCurrentAssignment($emp->id)?->organizationalUnitId)->toBe($unit->id)
        ->and(app(EmployeeSupervisorQueryInterface::class)->getCurrentSupervisor($emp->id)?->supervisorEmployeeId)->toBe($sup->id);
});
