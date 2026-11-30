<?php

declare(strict_types=1);

use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Database\Seeders\OrganizationalTransitionSeeder;

it('ejecuta seeders de transicion de forma idempotente preservando IDs, datos personales, equipos y asignaciones existentes', function () {
    // 1. Escenario con datos existentes: directorate + department + position sin unit_id + unidad inactiva + empleados
    $dir = Directorate::create(['name' => 'Dir Seeder Test', 'is_active' => true]);
    $dep = Department::create(['directorate_id' => $dir->id, 'name' => 'Dep Seeder Test', 'is_active' => true]);
    $inactiveDir = Directorate::create(['name' => 'Dir Inactiva Test', 'is_active' => false]);

    $pos = Position::create([
        'department_id' => $dep->id,
        'organizational_unit_id' => null,
        'name' => 'Cargo Seeder Test',
        'position_code' => 'POS-SEED-1',
        'is_active' => true,
    ]);

    $team = Team::factory()->create(['is_active' => true]);
    $sup = Employee::factory()->create([
        'department_id' => $dep->id,
        'first_name' => 'SupervisorOriginal',
        'hire_date' => '2024-01-10',
        'is_active' => true,
    ]);
    $empWithMissingAssign = Employee::factory()->create([
        'department_id' => $dep->id,
        'parent_id' => $sup->id,
        'first_name' => 'EmpleadoSinAsignacion',
        'hire_date' => '2025-03-15',
        'team_id' => $team->id,
        'is_active' => true,
    ]);
    $empUnmapped = Employee::factory()->create([
        'department_id' => null,
        'parent_id' => null,
        'first_name' => 'EmpleadoSinDep',
        'is_active' => true,
    ]);

    TeamMember::create([
        'team_id' => $team->id,
        'employee_id' => $empWithMissingAssign->id,
        'joined_at' => '2025-03-15',
        'is_active' => true,
    ]);

    // Primera ejecución
    app(OrganizationalTransitionSeeder::class)->run();

    $createdUnit = OrganizationalUnit::query()
        ->whereRaw("metadata->>'legacy_table' = 'departments'")
        ->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$dep->id])
        ->first();

    $inactiveUnit = OrganizationalUnit::query()
        ->whereRaw("metadata->>'legacy_table' = 'directorates'")
        ->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$inactiveDir->id])
        ->first();

    expect($createdUnit)->not->toBeNull()
        ->and($inactiveUnit)->not->toBeNull()
        ->and($inactiveUnit->is_active)->toBeFalse()
        ->and($pos->fresh()?->organizational_unit_id)->toBe($createdUnit->id)
        ->and(EmployeeOrganizationalAssignment::where('employee_id', $empWithMissingAssign->id)->whereNull('valid_until')->value('organizational_unit_id'))->toBe($createdUnit->id)
        ->and(EmployeeSupervisor::where('employee_id', $empWithMissingAssign->id)->whereNull('valid_until')->value('supervisor_employee_id'))->toBe($sup->id)
        ->and(EmployeeOrganizationalAssignment::where('employee_id', $empUnmapped->id)->whereNull('valid_until')->exists())->toBeFalse();

    $unitIdBefore = $createdUnit->id;
    $assignCountBefore = EmployeeOrganizationalAssignment::count();
    $supCountBefore = EmployeeSupervisor::count();

    // Segunda ejecución: 100% idempotente (sin duplicados ni reactivaciones)
    app(OrganizationalTransitionSeeder::class)->run();

    expect($createdUnit->fresh()?->id)->toBe($unitIdBefore)
        ->and($inactiveUnit->fresh()?->is_active)->toBeFalse()
        ->and(EmployeeOrganizationalAssignment::count())->toBe($assignCountBefore)
        ->and(EmployeeSupervisor::count())->toBe($supCountBefore)
        ->and($empWithMissingAssign->fresh()?->first_name)->toBe('EmpleadoSinAsignacion')
        ->and($empWithMissingAssign->fresh()?->hire_date?->toDateString())->toBe('2025-03-15')
        ->and(TeamMember::where('employee_id', $empWithMissingAssign->id)->where('is_active', true)->count())->toBe(1);
});

it('conserva asignaciones y supervisores validos existentes sin sobrescribirlos', function () {
    $dir = Directorate::create(['name' => 'Dir Preserve', 'is_active' => true]);
    $dep = Department::create(['directorate_id' => $dir->id, 'name' => 'Dep Preserve', 'is_active' => true]);

    app(OrganizationalTransitionSeeder::class)->run();

    $customUnit = OrganizationalUnit::create([
        'code' => 'CUSTOM-PRESERVE',
        'name' => 'Unidad Manual',
        'type' => 'unit',
        'is_active' => true,
        'sort_order' => 99,
    ]);

    $supCustom = Employee::factory()->create(['is_active' => true]);
    $supLegacy = Employee::factory()->create(['is_active' => true]);
    $emp = Employee::factory()->create([
        'department_id' => $dep->id,
        'parent_id' => $supLegacy->id,
        'is_active' => true,
    ]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $emp->id,
        'organizational_unit_id' => $customUnit->id,
        'valid_from' => '2026-01-01',
        'reason' => 'Asignación oficial previa',
    ]));

    app(AssignEmployeeSupervisorAction::class)->execute(AssignEmployeeSupervisorDTO::fromArray([
        'employee_id' => $emp->id,
        'supervisor_employee_id' => $supCustom->id,
        'valid_from' => '2026-01-01',
    ]));

    app(OrganizationalTransitionSeeder::class)->run();

    expect(EmployeeOrganizationalAssignment::where('employee_id', $emp->id)->whereNull('valid_until')->value('organizational_unit_id'))->toBe($customUnit->id)
        ->and(EmployeeSupervisor::where('employee_id', $emp->id)->whereNull('valid_until')->value('supervisor_employee_id'))->toBe($supCustom->id);
});

it('ejecuta comando artisan organization:normalize-data en modo diagnose y verify', function () {
    $this->artisan('organization:normalize-data --diagnose')->assertExitCode(0);
    $this->artisan('organization:normalize-data --verify')->assertExitCode(0);
});
