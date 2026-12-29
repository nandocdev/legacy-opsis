<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Queries\GetOrganizationalHeadcountQuery;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\ChangeEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\EndEmployeeOrganizationalAssignmentAction;
use App\Modules\PersonnelModule\Actions\GetStaffingSummaryAction;
use App\Modules\PersonnelModule\Actions\RemoveEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\SyncEmployeeTeamsWithCiscoAction;
use App\Modules\PersonnelModule\Actions\SyncTeamsWithCiscoAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Events\EmployeeOrganizationalUnitAssigned;
use App\Modules\PersonnelModule\Events\EmployeeSupervisorAssigned;
use App\Modules\PersonnelModule\Events\EmployeeSupervisorChanged;
use App\Modules\PersonnelModule\Events\EmployeeSupervisorRemoved;
use App\Modules\PersonnelModule\Events\EmployeeTransferred;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Livewire\ManageOrganizationalAssignments;
use App\Modules\PersonnelModule\Livewire\ManageSupervision;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\DTOs\Employees\EmployeeOrganizationalAssignmentDTO;
use App\Shared\DTOs\Employees\EmployeeSummaryDTO;
use App\Shared\DTOs\Employees\EmployeeSupervisorDTO;
use App\Shared\Infrastructure\Cisco\CiscoFinesseClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

it('gestiona asignaciones organizacionales, transferencias, historial e invariantes PostgreSQL', function () {
    Event::fake([EmployeeOrganizationalUnitAssigned::class, EmployeeTransferred::class]);

    $createUnit = app(CreateOrganizationalUnitAction::class);
    $unitA = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P2-U1',
        'name' => 'Unidad A',
        'type' => 'unit',
    ]));
    $unitB = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P2-U2',
        'name' => 'Unidad B',
        'type' => 'unit',
    ]));
    $inactiveUnit = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P2-U3',
        'name' => 'Unidad Inactiva',
        'type' => 'unit',
        'is_active' => false,
    ]));

    $employee = Employee::factory()->create(['is_active' => true]);

    $assign = app(AssignEmployeeToOrganizationalUnitAction::class);
    $transfer = app(TransferEmployeeAction::class);

    // Unidad inexistente e inactiva
    expect(fn () => $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $employee->id,
        'organizational_unit_id' => 999999,
        'valid_from' => '2026-01-01',
    ])))->toThrow(PersonnelDomainException::class);

    expect(fn () => $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $inactiveUnit->id,
        'valid_from' => '2026-01-01',
    ])))->toThrow(PersonnelDomainException::class);

    // Asignación inicial + idempotencia
    $a1 = $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $unitA->id,
        'valid_from' => '2026-01-01',
        'reason' => 'Alta inicial',
    ]));
    $a1Repeat = $assign->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $unitA->id,
        'valid_from' => '2026-01-01',
    ]));

    expect($a1Repeat->id)->toBe($a1->id);
    Event::assertDispatched(EmployeeOrganizationalUnitAssigned::class, 1);

    // Transferencia en fecha posterior + transferencia el mismo día
    $a2 = $transfer->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $unitB->id,
        'valid_from' => '2026-02-01',
        'reason' => 'Traslado operativo',
    ]));
    $a3 = $transfer->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $unitA->id,
        'valid_from' => '2026-02-01',
        'reason' => 'Ajuste mismo día',
    ]));

    Event::assertDispatched(EmployeeTransferred::class, 2);

    $query = app(EmployeeOrganizationalAssignmentQueryInterface::class);
    expect($query->getCurrentAssignment($employee->id)?->organizationalUnitId)->toBe($unitA->id)
        ->and($query->getAssignmentHistory($employee->id))->toHaveCount(3);

    // PostgreSQL impide dos asignaciones vigentes simultáneas
    expect(fn () => DB::transaction(fn () => EmployeeOrganizationalAssignment::query()->create([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $unitB->id,
        'valid_from' => '2026-03-01',
        'valid_until' => null,
    ])))->toThrow(QueryException::class);

    // PostgreSQL EXCLUDE USING gist impide intervalos solapados
    expect(fn () => DB::transaction(fn () => EmployeeOrganizationalAssignment::query()->create([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $unitB->id,
        'valid_from' => '2026-01-10',
        'valid_until' => '2026-01-20',
    ])))->toThrow(QueryException::class);

    // Cerrar asignación con fecha inválida falla
    expect(fn () => app(EndEmployeeOrganizationalAssignmentAction::class)->execute($employee->id, '2025-12-31'))
        ->toThrow(PersonnelDomainException::class);
});

it('gestiona supervision independiente, historial y prevencion de ciclos en PostgreSQL', function () {
    Event::fake([
        EmployeeSupervisorAssigned::class,
        EmployeeSupervisorChanged::class,
        EmployeeSupervisorRemoved::class,
    ]);

    $empA = Employee::factory()->create(['is_active' => true]);
    $empB = Employee::factory()->create(['is_active' => true]);
    $empC = Employee::factory()->create(['is_active' => true]);
    $inactive = Employee::factory()->create(['is_active' => false]);

    $assign = app(AssignEmployeeSupervisorAction::class);
    $change = app(ChangeEmployeeSupervisorAction::class);
    $remove = app(RemoveEmployeeSupervisorAction::class);

    // Auto-supervisión y supervisor inactivo
    expect(fn () => $assign->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $empA->id,
        'supervisor_employee_id' => $empA->id,
        'valid_from' => '2026-01-01',
    ])))->toThrow(PersonnelDomainException::class);

    expect(fn () => $assign->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $empA->id,
        'supervisor_employee_id' => $inactive->id,
        'valid_from' => '2026-01-01',
    ])))->toThrow(PersonnelDomainException::class);

    // A -> supervisado por B; B -> supervisado por C
    $assign->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $empA->id,
        'supervisor_employee_id' => $empB->id,
        'valid_from' => '2026-01-01',
    ]));
    $assign->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $empB->id,
        'supervisor_employee_id' => $empC->id,
        'valid_from' => '2026-01-01',
    ]));
    Event::assertDispatched(EmployeeSupervisorAssigned::class, 2);

    // Ciclo indirecto: C no puede ser supervisado por A
    expect(fn () => $assign->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $empC->id,
        'supervisor_employee_id' => $empA->id,
        'valid_from' => '2026-01-05',
    ])))->toThrow(PersonnelDomainException::class);

    // PostgreSQL CHECK impide autorrelación directa
    expect(fn () => DB::transaction(fn () => EmployeeSupervisor::query()->create([
        'employee_id' => $empC->id,
        'supervisor_employee_id' => $empC->id,
        'valid_from' => '2026-01-05',
    ])))->toThrow(QueryException::class);

    // Cambiar supervisor de A (B -> C) y retirar
    $change->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $empA->id,
        'supervisor_employee_id' => $empC->id,
        'valid_from' => '2026-02-01',
    ]));
    Event::assertDispatched(EmployeeSupervisorChanged::class, 1);

    $supQuery = app(EmployeeSupervisorQueryInterface::class);
    expect($supQuery->getSubtreeIds($empC->id))->toContain($empB->id, $empA->id)
        ->and($supQuery->getSupervisorHistory($empA->id))->toHaveCount(2);

    $remove->execute($empA->id, '2026-03-01');
    Event::assertDispatched(EmployeeSupervisorRemoved::class, 1);
    expect($supQuery->getCurrentSupervisor($empA->id))->toBeNull();
});

it('integra dotacion y bloqueo de desactivacion con OrganizationModule mediante contratos DTO', function () {
    $createUnit = app(CreateOrganizationalUnitAction::class);
    $root = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'INT-ROOT',
        'name' => 'Raíz Integración',
        'type' => 'directorate',
    ]));
    $child = $createUnit->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $root->id,
        'code' => 'INT-CHILD',
        'name' => 'Hija Integración',
        'type' => 'department',
    ]));

    $emp = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $emp->id,
        'organizational_unit_id' => $child->id,
        'valid_from' => '2026-01-01',
    ]));

    $headcount = app(GetOrganizationalHeadcountQuery::class)->execute($root->id);
    expect($headcount->available)->toBeTrue()
        ->and($headcount->directCount)->toBe(0)
        ->and($headcount->subtreeCount)->toBe(1);

    // No se puede desactivar unidad con empleados activos
    expect(fn () => app(DeactivateOrganizationalUnitAction::class)->execute($child->id))
        ->toThrow(OrganizationalUnitHierarchyException::class);

    // Contratos públicos devuelven DTOs sin exponer modelos Eloquent
    $dirResult = app(EmployeeDirectoryQueryInterface::class)->findById($emp->id);
    $assignResult = app(EmployeeOrganizationalAssignmentQueryInterface::class)->getCurrentAssignment($emp->id);
    expect($dirResult)->toBeInstanceOf(EmployeeSummaryDTO::class)->not->toBeInstanceOf(Model::class)
        ->and($assignResult)->toBeInstanceOf(EmployeeOrganizationalAssignmentDTO::class)->not->toBeInstanceOf(Model::class);

    // GetStaffingSummaryAction funciona usando PositionCatalogQueryInterface
    $summary = app(GetStaffingSummaryAction::class)->execute();
    expect($summary)->toHaveKeys(['stats', 'byTeam', 'byPosition', 'byStatus']);
});

it('sincroniza Cisco sin reactivar equipos inactivos ni alterar unidad organizacional', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'CISCO-U1',
        'name' => 'Unidad Cisco',
        'type' => 'unit',
    ]));

    $emp = Employee::factory()->create([
        'username' => 'agent_cisco_1',
        'cisco_username' => 'agent_cisco_1',
        'is_active' => true,
    ]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $emp->id,
        'organizational_unit_id' => $unit->id,
        'valid_from' => '2026-01-01',
    ]));

    $activeTeam = Team::factory()->create(['cisco_team_id' => '101', 'is_active' => true, 'name' => 'Old Name']);
    $inactiveTeam = Team::factory()->create(['cisco_team_id' => '102', 'is_active' => false, 'name' => 'Disabled Team']);

    $mockClient = Mockery::mock(CiscoFinesseClient::class);
    $mockClient->shouldReceive('getTeams')->andReturn([
        ['id' => '101', 'name' => 'Renamed Team'],
        ['id' => '102', 'name' => 'Disabled Team'],
    ]);
    $mockClient->shouldReceive('getUsers')->andReturn([
        ['loginId' => 'agent_cisco_1', 'teamId' => '101'],
        ['loginId' => 'agent_cisco_1', 'teamId' => '102'],
    ]);

    (new SyncTeamsWithCiscoAction($mockClient))->execute();
    (new SyncTeamsWithCiscoAction($mockClient))->execute(); // Idempotente
    expect($inactiveTeam->fresh()?->is_active)->toBeFalse()
        ->and($activeTeam->fresh()?->name)->toBe('Renamed Team')
        ->and(Team::where('cisco_team_id', '101')->count())->toBe(1);

    $syncEmp = new SyncEmployeeTeamsWithCiscoAction($mockClient);
    $syncEmp->execute();
    $syncEmp->execute(); // Idempotente

    expect(TeamMember::where('employee_id', $emp->id)->where('is_active', true)->count())->toBe(1)
        ->and(app(EmployeeOrganizationalAssignmentQueryInterface::class)->getCurrentAssignment($emp->id)?->organizationalUnitId)->toBe($unit->id);
});

it('ejecuta backfill idempotente de asignaciones y supervisores', function () {
    $dir = Directorate::create(['name' => 'Dir Backfill', 'is_active' => true]);
    $dep = Department::create(['directorate_id' => $dir->id, 'name' => 'Dep Backfill', 'is_active' => true]);

    app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'BF-DEP-1',
        'name' => 'Dep Backfill',
        'type' => 'department',
        'metadata' => ['legacy_table' => 'departments', 'legacy_id' => $dep->id],
    ]));

    $sup = Employee::factory()->create(['department_id' => $dep->id, 'parent_id' => null, 'is_active' => true]);
    $emp = Employee::factory()->create(['department_id' => $dep->id, 'parent_id' => $sup->id, 'is_active' => true]);

    $migration = require base_path('app/Modules/PersonnelModule/Database/Migrations/2026_11_27_000012_backfill_personnel_organizational_assignments_and_supervisors.php');
    $migration->up();
    $migration->up(); // Idempotente

    expect(EmployeeOrganizationalAssignment::where('employee_id', $emp->id)->whereNull('valid_until')->count())->toBe(1)
        ->and(EmployeeSupervisor::where('employee_id', $emp->id)->whereNull('valid_until')->value('supervisor_employee_id'))->toBe($sup->id);
});

it('permite administrar asignaciones organizacionales y supervision desde Livewire con autorizacion', function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    foreach (['employees.view', 'employees.view.all', 'employees.edit.all'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $user = User::factory()->create();
    $user->givePermissionTo(['employees.view', 'employees.view.all', 'employees.edit.all']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'UI-P2-A',
        'name' => 'Unidad UI A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'UI-P2-B',
        'name' => 'Unidad UI B',
        'type' => 'unit',
    ]));

    $emp = Employee::factory()->create(['is_active' => true]);
    $sup = Employee::factory()->create(['is_active' => true]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $emp->id,
        'organizational_unit_id' => $unitA->id,
        'valid_from' => '2026-01-01',
    ]));

    Livewire::actingAs($user)
        ->test(ManageOrganizationalAssignments::class)
        ->call('selectEmployee', $emp->id)
        ->set('targetUnitId', $unitB->id)
        ->set('validFrom', '2026-02-01')
        ->set('reason', 'Cambio desde UI')
        ->call('transfer')
        ->assertHasNoErrors();

    expect(app(EmployeeOrganizationalAssignmentQueryInterface::class)->getCurrentAssignment($emp->id)?->organizationalUnitId)->toBe($unitB->id);

    Livewire::actingAs($user)
        ->test(ManageSupervision::class)
        ->call('selectEmployee', $emp->id)
        ->set('supervisorEmployeeId', $sup->id)
        ->set('validFrom', '2026-02-01')
        ->call('assignSupervisor')
        ->assertHasNoErrors();

    $supDto = app(EmployeeSupervisorQueryInterface::class)->getCurrentSupervisor($emp->id);
    expect($supDto)->toBeInstanceOf(EmployeeSupervisorDTO::class)
        ->and($supDto?->supervisorEmployeeId)->toBe($sup->id);
});
