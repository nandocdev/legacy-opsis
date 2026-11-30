<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\CreatePositionAction;
use App\Modules\OrganizationModule\Actions\UpdatePositionAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\DTOs\PositionDTO;
use App\Modules\OrganizationModule\Livewire\CreatePosition;
use App\Modules\OrganizationModule\Livewire\EditPosition;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\CreateEmployeeAction;
use App\Modules\PersonnelModule\Actions\UpdateEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\CreateEmployeeDTO;
use App\Modules\PersonnelModule\DTOs\UpdateEmployeeDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\PersonnelModule\Models\EmploymentStatus;
use App\Modules\PersonnelModule\Repositories\EloquentEmployeeRepository;
use Livewire\Livewire;

it('P1-1: Position CRUD escribe y actualiza organizational_unit_id directamente sin depender de department_id', function () {
    Permission::firstOrCreate(['name' => 'positions.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'positions.update', 'guard_name' => 'web']);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->givePermissionTo(['positions.create', 'positions.update']);
    $this->actingAs($admin);

    $unit1 = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P1-POS-U1',
        'name' => 'Unidad Posición 1',
        'type' => 'unit',
    ]));
    $unit2 = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P1-POS-U2',
        'name' => 'Unidad Posición 2',
        'type' => 'unit',
    ]));

    Livewire::test(CreatePosition::class)
        ->set('form.name', 'Analista WFM P1')
        ->set('form.position_code', 'P1-WFM-01')
        ->set('form.organizational_unit_id', $unit1->id)
        ->call('save')
        ->assertHasNoErrors();

    $position = Position::where('position_code', 'P1-WFM-01')->firstOrFail();
    expect($position->organizational_unit_id)->toBe($unit1->id)
        ->and($position->department_id)->toBeNull();

    Livewire::test(EditPosition::class, ['position' => $position])
        ->set('form.organizational_unit_id', $unit2->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($position->fresh()->organizational_unit_id)->toBe($unit2->id);

    // También vía Actions/DTO directo
    $direct = app(CreatePositionAction::class)->execute(PositionDTO::fromArray([
        'organizational_unit_id' => $unit1->id,
        'name' => 'Coordinador P1',
        'position_code' => 'P1-WFM-02',
    ]));
    expect($direct->organizational_unit_id)->toBe($unit1->id);

    $updated = app(UpdatePositionAction::class)->execute($direct, PositionDTO::fromArray([
        'organizational_unit_id' => $unit2->id,
        'name' => 'Coordinador P1 v2',
        'position_code' => 'P1-WFM-02',
    ]));
    expect($updated->organizational_unit_id)->toBe($unit2->id);
});

it('P1-2: CreateEmployeeAction y UpdateEmployeeAction registran adscripción oficial en employee_organizational_assignments', function () {
    $unit1 = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P1-EMP-U1',
        'name' => 'Unidad Alta 1',
        'type' => 'unit',
    ]));
    $unit2 = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P1-EMP-U2',
        'name' => 'Unidad Alta 2',
        'type' => 'unit',
    ]));
    $status = EmploymentStatus::create(['name' => 'Activo P1', 'code' => 'ACT-P1']);

    $employee = app(CreateEmployeeAction::class)->execute(CreateEmployeeDTO::fromArray([
        'employee_number' => 'P1-9001',
        'username' => 'p1user9001',
        'first_name' => 'Elena',
        'last_name' => 'Vega',
        'email' => 'elena.vega.p1@example.com',
        'birth_date' => '1992-05-10',
        'hire_date' => now()->toDateString(),
        'employment_status_id' => $status->id,
        'organizational_unit_id' => $unit1->id,
    ]));

    expect($employee->currentOrganizationalAssignment?->organizational_unit_id)->toBe($unit1->id);

    app(UpdateEmployeeAction::class)->execute($employee, UpdateEmployeeDTO::fromArray([
        'organizational_unit_id' => $unit2->id,
    ]));

    expect($employee->fresh()->currentOrganizationalAssignment?->organizational_unit_id)->toBe($unit2->id);
});

it('P1-3: EloquentEmployeeRepository::getSubordinateIds consulta employee_supervisors y no employees.parent_id', function () {
    $supervisor = Employee::factory()->create(['is_active' => true]);
    $subordinate = Employee::factory()->create(['parent_id' => null, 'is_active' => true]);
    $grandSub = Employee::factory()->create(['parent_id' => null, 'is_active' => true]);

    app(AssignEmployeeSupervisorAction::class)->execute(new AssignEmployeeSupervisorDTO(
        employeeId: $subordinate->id,
        supervisorEmployeeId: $supervisor->id,
        validFrom: now()->toDateString(),
    ));

    app(AssignEmployeeSupervisorAction::class)->execute(new AssignEmployeeSupervisorDTO(
        employeeId: $grandSub->id,
        supervisorEmployeeId: $subordinate->id,
        validFrom: now()->toDateString(),
    ));

    $subIds = app(EloquentEmployeeRepository::class)->getSubordinateIds($supervisor->id);

    expect($subIds)->toContain($subordinate->id)
        ->and($subIds)->toContain($grandSub->id);
});

it('P1-4: scopeActiveAt aplica intervalo semiabierto [valid_from, valid_until) en scopes, adscripciones y supervisión', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P1-TMP-U1',
        'name' => 'Unidad Temporal',
        'type' => 'unit',
    ]));

    $user = User::factory()->create(['is_active' => true]);
    $supervisor = Employee::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create(['is_active' => true]);

    UserOrganizationalScope::query()->create([
        'user_id' => $user->id,
        'organizational_unit_id' => $unit->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-10',
        'valid_until' => '2026-01-20',
    ]);

    EmployeeOrganizationalAssignment::query()->create([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $unit->id,
        'valid_from' => '2026-01-10',
        'valid_until' => '2026-01-20',
    ]);

    EmployeeSupervisor::query()->create([
        'employee_id' => $employee->id,
        'supervisor_employee_id' => $supervisor->id,
        'valid_from' => '2026-01-10',
        'valid_until' => '2026-01-20',
    ]);

    // Dentro de [2026-01-10, 2026-01-20)
    expect(UserOrganizationalScope::query()->where('user_id', $user->id)->activeAt('2026-01-10')->exists())->toBeTrue()
        ->and(UserOrganizationalScope::query()->where('user_id', $user->id)->activeAt('2026-01-19')->exists())->toBeTrue()
        ->and(EmployeeOrganizationalAssignment::query()->where('employee_id', $employee->id)->activeAt('2026-01-10')->exists())->toBeTrue()
        ->and(EmployeeSupervisor::query()->where('employee_id', $employee->id)->activeAt('2026-01-10')->exists())->toBeTrue();

    // En valid_until (exclusivo) y antes de valid_from (futuro) -> false
    expect(UserOrganizationalScope::query()->where('user_id', $user->id)->activeAt('2026-01-20')->exists())->toBeFalse()
        ->and(UserOrganizationalScope::query()->where('user_id', $user->id)->activeAt('2026-01-09')->exists())->toBeFalse()
        ->and(EmployeeOrganizationalAssignment::query()->where('employee_id', $employee->id)->activeAt('2026-01-20')->exists())->toBeFalse()
        ->and(EmployeeSupervisor::query()->where('employee_id', $employee->id)->activeAt('2026-01-20')->exists())->toBeFalse();
});
