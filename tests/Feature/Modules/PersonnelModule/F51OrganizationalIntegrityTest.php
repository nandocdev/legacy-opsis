<?php

declare(strict_types=1);

use App\Modules\CoreModule\Actions\GrantOrganizationalScopeAction;
use App\Modules\CoreModule\DTOs\GrantOrganizationalScopeDTO;
use App\Modules\CoreModule\Listeners\SyncOrganizationalResponsibilityScopeListener;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\AssignOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\EndOrganizationalUnitResponsibilityAction;
use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\DTOs\EndOrganizationalUnitResponsibilityDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibilityEnded;
use App\Modules\OrganizationModule\Events\OrganizationalUnitResponsibleAssigned;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\CreateEmployeeAction;
use App\Modules\PersonnelModule\Actions\ProcessEmployeeImportChunkAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\DTOs\CreateEmployeeDTO;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeImportBatch;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\PersonnelModule\Models\EmploymentStatus;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use Database\Seeders\EmployeeOrganizationalAssignmentTransitionSeeder;
use Illuminate\Support\Facades\Config;

function f51MakeUnit(string $code, string $name = 'Unidad F51'): OrganizationalUnit
{
    return app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => $code,
        'name' => $name,
        'type' => 'unit',
    ]));
}

function f51HireData(string $prefix, int $unitId, string $hireDate = '2026-01-01'): array
{
    return [
        'employee_number' => $prefix.'-001',
        'username' => strtolower($prefix).'_user',
        'first_name' => 'Nombre',
        'last_name' => 'Prueba',
        'email' => strtolower($prefix).'@example.test',
        'birth_date' => '1990-01-01',
        'hire_date' => $hireDate,
        'organizational_unit_id' => $unitId,
    ];
}

it('F5.1-1: el alta sin unidad organizacional es rechazada y no crea el empleado', function () {
    $action = app(CreateEmployeeAction::class);

    $data = f51HireData('F51NOU', 0);
    unset($data['organizational_unit_id']);

    try {
        $action->execute(CreateEmployeeDTO::fromArray($data));
        $this->fail('Se esperaba PersonnelDomainException::organizationalUnitRequired');
    } catch (PersonnelDomainException $e) {
        expect($e->getMessage())->toContain('unidad organizacional');
    }

    expect(Employee::where('employee_number', 'F51NOU-001')->exists())->toBeFalse();
});

it('F5.1-2: transferencia histórica cierra el período anterior y conserva la atribución por fecha', function () {
    $unitA = f51MakeUnit('F51-UA');
    $unitB = f51MakeUnit('F51-UB');

    $employee = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray(f51HireData('F51TR', $unitA->id)));

    app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unitB->id,
        validFrom: '2026-02-01',
        reason: 'Traslado F5.1',
    ));

    $history = EmployeeOrganizationalAssignment::where('employee_id', $employee->id)->orderBy('valid_from')->get();

    expect($history)->toHaveCount(2)
        ->and($history[0]->organizational_unit_id)->toBe($unitA->id)
        ->and($history[0]->valid_until->toDateString())->toBe('2026-02-01')
        ->and($history[1]->organizational_unit_id)->toBe($unitB->id)
        ->and($history[1]->valid_until)->toBeNull();

    $query = app(EmployeeOrganizationalAssignmentQueryInterface::class);
    expect($query->getCurrentAssignment($employee->id)?->organizationalUnitId)->toBe($unitB->id)
        ->and($query->getAssignmentHistory($employee->id))->toHaveCount(2);
});

it('F5.1-3: transferencia futura no genera solapamientos y respeta el intervalo semiabierto', function () {
    $unitA = f51MakeUnit('F51-FA');
    $unitB = f51MakeUnit('F51-FB');

    $employee = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray(f51HireData('F51FU', $unitA->id)));

    $future = now()->addDays(30)->toDateString();
    app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $unitB->id,
        validFrom: $future,
        reason: 'Traslado futuro F5.1',
    ));

    $rows = EmployeeOrganizationalAssignment::where('employee_id', $employee->id)->orderBy('valid_from')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->valid_until->toDateString())->toBe($future)
        ->and($rows[1]->valid_from->toDateString())->toBe($future)
        ->and(EmployeeOrganizationalAssignment::where('employee_id', $employee->id)->whereNull('valid_until')->count())->toBe(1);
});

it('F5.1-4: supervisores vigentes y anteriores, sin ciclos ni auto-supervisión', function () {
    $unit = f51MakeUnit('F51-SUP');
    $supA = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray(f51HireData('F51SA', $unit->id)));
    $supB = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray(f51HireData('F51SB', $unit->id)));
    $emp = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray(f51HireData('F51SE', $unit->id)));

    $assignSup = app(AssignEmployeeSupervisorAction::class);
    $assignSup->execute(new AssignEmployeeSupervisorDTO(employeeId: $emp->id, supervisorEmployeeId: $supA->id, validFrom: '2026-01-01'));
    $assignSup->execute(new AssignEmployeeSupervisorDTO(employeeId: $emp->id, supervisorEmployeeId: $supB->id, validFrom: '2026-03-01'));

    $history = EmployeeSupervisor::where('employee_id', $emp->id)->orderBy('valid_from')->get();
    expect($history)->toHaveCount(2)
        ->and($history[0]->supervisor_employee_id)->toBe($supA->id)
        ->and($history[0]->valid_until->toDateString())->toBe('2026-03-01')
        ->and($history[1]->supervisor_employee_id)->toBe($supB->id)
        ->and($history[1]->valid_until)->toBeNull();

    expect(fn () => $assignSup->execute(new AssignEmployeeSupervisorDTO(employeeId: $emp->id, supervisorEmployeeId: $emp->id, validFrom: '2026-04-01')))
        ->toThrow(PersonnelDomainException::class);

    expect(fn () => $assignSup->execute(new AssignEmployeeSupervisorDTO(employeeId: $supB->id, supervisorEmployeeId: $emp->id, validFrom: '2026-04-01')))
        ->toThrow(PersonnelDomainException::class);
});

it('F5.1-5: empleado sin adscripción es reportado como pendiente por el diagnóstico oficial', function () {
    $orphan = Employee::factory()->create(['is_active' => true, 'department_id' => null]);

    $query = app(EmployeeOrganizationalAssignmentQueryInterface::class);
    expect($query->getCurrentAssignment($orphan->id))->toBeNull();

    $diagnosis = app(EmployeeOrganizationalAssignmentTransitionSeeder::class)->diagnose();
    $pendingIds = array_column($diagnosis['pending'], 'employee_id');

    expect($pendingIds)->toContain($orphan->id);
});

it('F5.1-6: múltiples membresías operativas no alteran la adscripción organizacional', function () {
    $unit = f51MakeUnit('F51-MM');
    $employee = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray(f51HireData('F51MM', $unit->id)));

    $teamA = Team::create(['name' => 'Team F51 A', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team F51 B', 'is_active' => true]);
    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $employee->id, 'joined_at' => '2026-01-01', 'is_active' => true]);
    TeamMember::create(['team_id' => $teamB->id, 'employee_id' => $employee->id, 'joined_at' => '2026-02-01', 'is_active' => true]);

    $query = app(EmployeeOrganizationalAssignmentQueryInterface::class);
    expect($query->getCurrentAssignment($employee->id)?->organizationalUnitId)->toBe($unit->id)
        ->and($query->getEmployeeIdsByUnit($unit->id, false))->toContain($employee->id)
        ->and(TeamMember::where('employee_id', $employee->id)->where('is_active', true)->count())->toBe(2);
});

it('F5.1-7: scopes manuales coexisten con derivados y sobreviven al fin de la responsabilidad', function () {
    Config::set('core.auto_grant_responsibility_scope', true);

    $unit = f51MakeUnit('F51-RU');
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['is_active' => true, 'user_id' => $user->id]);

    app(GrantOrganizationalScopeAction::class)->execute(GrantOrganizationalScopeDTO::fromArray([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => true,
        'valid_from' => '2026-01-01',
        'reason' => 'Manual F5.1',
    ]));

    $listener = app(SyncOrganizationalResponsibilityScopeListener::class);
    $listener->handleAssigned(new OrganizationalUnitResponsibleAssigned(
        unitId: $unit->id,
        employeeId: $employee->id,
        validFrom: '2026-02-01',
        validUntil: null,
        assignedBy: null,
        reason: 'Designación F5.1',
    ));

    $derivedMarker = 'auto:unit_responsibility:'.$unit->id;
    $derived = UserOrganizationalScope::where('user_id', $user->id)->where('reason', $derivedMarker)->whereNull('revoked_at')->first();
    expect($derived)->not->toBeNull()
        ->and((bool) $derived->include_descendants)->toBeFalse();

    $listener->handleEnded(new OrganizationalUnitResponsibilityEnded(
        unitId: $unit->id,
        employeeId: $employee->id,
        validUntil: now()->toDateString(),
        endedBy: null,
        reason: 'Fin F5.1',
    ));

    expect(UserOrganizationalScope::where('user_id', $user->id)->where('reason', $derivedMarker)->whereNull('revoked_at')->exists())->toBeFalse();

    $manual = UserOrganizationalScope::where('user_id', $user->id)->where('reason', 'Manual F5.1')->first();
    expect($manual)->not->toBeNull()
        ->and($manual->revoked_at)->toBeNull()
        ->and((bool) $manual->include_descendants)->toBeTrue();
});

it('F5.1-8: responsable con período vencido y unidad inactiva sin asignaciones nuevas', function () {
    $unit = f51MakeUnit('F51-RV');
    $employee = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray(f51HireData('F51RV', $unit->id)));

    app(AssignOrganizationalUnitResponsibleAction::class)->execute(new AssignOrganizationalUnitResponsibleDTO(
        unitId: $unit->id,
        employeeId: $employee->id,
        validFrom: '2026-01-01',
    ));
    app(EndOrganizationalUnitResponsibilityAction::class)->execute(new EndOrganizationalUnitResponsibilityDTO(
        unitId: $unit->id,
        validUntil: '2026-06-30',
    ));

    expect(OrganizationalUnitResponsibility::where('organizational_unit_id', $unit->id)->whereNull('valid_until')->exists())->toBeFalse();

    $inactive = OrganizationalUnit::create([
        'code' => 'F51-INACT',
        'name' => 'Unidad Inactiva F51',
        'type' => 'unit',
        'is_active' => false,
    ]);

    expect(fn () => app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $employee->id,
        organizationalUnitId: $inactive->id,
        validFrom: '2026-07-01',
    )))->toThrow(PersonnelDomainException::class);
});

it('F5.1-9: la importación masiva rechaza filas sin unidad resoluble en lugar de crear empleados sin adscripción', function () {
    $unit = f51MakeUnit('F51-IMP');
    $team = Team::create(['name' => 'Team F51 Imp', 'is_active' => true]);
    $status = EmploymentStatus::create(['name' => 'Activo Imp', 'code' => 'ACT-IMP']);
    $directorate = Directorate::create(['name' => 'Dir Imp F51']);
    $department = Department::create(['directorate_id' => $directorate->id, 'name' => 'Dep Imp F51']);
    $positionWithUnit = Position::create([
        'name' => 'Con unidad',
        'position_code' => 'F51-PU',
        'department_id' => $department->id,
        'organizational_unit_id' => $unit->id,
    ]);
    $positionWithoutUnit = Position::create([
        'name' => 'Sin unidad',
        'position_code' => 'F51-PN',
        'organizational_unit_id' => null,
        'department_id' => null,
    ]);

    $batch = EmployeeImportBatch::create([
        'batch_id' => 'f51-imp-01',
        'original_filename' => 'f51.csv',
        'stored_path' => 'f51.csv',
        'status' => 'processing',
        'chunk_size' => 10,
        'total_rows' => 2,
        'processed_rows' => 0,
        'imported_rows' => 0,
        'rejected_rows' => 0,
    ]);

    $row = fn (string $prefix, int $positionId): array => [
        'employee_number' => $prefix,
        'username' => strtolower($prefix),
        'cisco_username' => strtolower($prefix).'-cisco',
        'first_name' => 'Imp',
        'last_name' => 'Test',
        'email' => strtolower($prefix).'@example.test',
        'position_id' => (string) $positionId,
        'team_id' => (string) $team->id,
        'department_id' => null,
        'organizational_unit_id' => null,
        'employment_status_id' => (string) $status->id,
        'hire_date' => '2026-01-15',
        'is_active' => '1',
        'is_manager' => '0',
    ];

    app(ProcessEmployeeImportChunkAction::class)->execute(
        (string) $batch->getKey(),
        [$row('F51IMP-OK', $positionWithUnit->id), $row('F51IMP-KO', $positionWithoutUnit->id)],
        2,
    );

    $batch->refresh();
    expect($batch->imported_rows)->toBe(1)
        ->and($batch->rejected_rows)->toBe(1)
        ->and(Employee::where('employee_number', 'F51IMP-OK')->exists())->toBeTrue()
        ->and(Employee::where('employee_number', 'F51IMP-KO')->exists())->toBeFalse();

    $okEmployee = Employee::where('employee_number', 'F51IMP-OK')->firstOrFail();
    expect($okEmployee->currentOrganizationalAssignment?->organizational_unit_id)->toBe($unit->id);
});
