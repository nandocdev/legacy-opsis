<?php

declare(strict_types=1);

use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\CreateEmployeeAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeToTeamAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\CreateEmployeeDTO;
use App\Modules\PersonnelModule\DTOs\TransferEmployeeToTeamDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\Contracts\Organization\PositionCatalogQueryInterface;
use Illuminate\Support\Facades\Schema;

it('crea empleado mediante CreateEmployeeAction registrando supervision y asignacion oficial sin escribir parent_id', function () {
    $dir = Directorate::create(['name' => 'Dir P5-1', 'is_active' => true]);
    $dep = Department::create(['directorate_id' => $dir->id, 'name' => 'Dep P5-1', 'is_active' => true]);
    $pos = Position::create([
        'department_id' => $dep->id,
        'name' => 'Operador P5',
        'position_code' => 'POS-P5-01',
        'is_active' => true,
    ]);

    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P5-DEP-1',
        'name' => 'Dep P5-1',
        'type' => 'department',
        'metadata' => ['legacy_table' => 'departments', 'legacy_id' => $dep->id],
    ]));

    $supervisor = Employee::factory()->create(['is_active' => true]);

    $dto = new CreateEmployeeDTO(
        employee_number: 'EMP-P5-001',
        username: 'emp_p5_001',
        first_name: 'Carlos',
        last_name: 'Prueba',
        email: 'carlos.p5@example.test',
        birth_date: '1990-01-01',
        gender: null,
        blood_type: null,
        phone: null,
        mobile_phone: null,
        address: null,
        township_id: null,
        department_id: $dep->id,
        position_id: $pos->id,
        employment_status_id: null,
        parent_id: $supervisor->id,
        user_id: null,
        hire_date: '2026-01-15',
        salary: null,
        is_active: true,
        is_manager: false,
        metadata: null,
    );

    $employee = app(CreateEmployeeAction::class)->execute($dto);

    expect($employee->parent_id)->toBeNull()
        ->and(app(EmployeeSupervisorQueryInterface::class)->getCurrentSupervisor($employee->id)?->supervisorEmployeeId)->toBe($supervisor->id)
        ->and(app(EmployeeOrganizationalAssignmentQueryInterface::class)->getCurrentAssignment($employee->id)?->organizationalUnitId)->toBe($unit->id);
});

it('preserva supervision oficial al transferir equipo operativo en TransferEmployeeToTeamAction', function () {
    $supervisor = Employee::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create(['is_active' => true]);
    $team = Team::factory()->create(['is_active' => true]);

    app(AssignEmployeeSupervisorAction::class)->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $employee->id,
        'supervisor_employee_id' => $supervisor->id,
        'valid_from' => '2026-01-01',
    ]));

    app(TransferEmployeeToTeamAction::class)->execute(TransferEmployeeToTeamDTO::fromArray([
        'employee_id' => $employee->id,
        'team_id' => $team->id,
        'joined_at' => '2026-02-01',
    ]));

    expect($employee->fresh()?->team_id)->toBe($team->id)
        ->and(app(EmployeeSupervisorQueryInterface::class)->getCurrentSupervisor($employee->id)?->supervisorEmployeeId)->toBe($supervisor->id);
});

it('expone organizationalUnitId en PositionCatalogQueryInterface y confirma esquema consolidado', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P5-POS-U1',
        'name' => 'Unidad Cargos',
        'type' => 'unit',
    ]));

    $pos = Position::create([
        'department_id' => null,
        'organizational_unit_id' => $unit->id,
        'name' => 'Cargo Independiente',
        'position_code' => 'POS-IND-01',
        'is_active' => true,
    ]);

    $dto = app(PositionCatalogQueryInterface::class)->findById($pos->id);
    expect($dto)->not->toBeNull()
        ->and($dto->organizationalUnitId)->toBe($unit->id)
        ->and(Schema::hasColumn('employees', 'organizational_unit_id'))->toBeFalse();
});
