<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use Illuminate\Support\Facades\Schema;

it('verifica retiro fisico de employees.organizational_unit_id y preservacion de estructuras operativas', function () {
    expect(Schema::hasColumn('employees', 'organizational_unit_id'))->toBeFalse()
        ->and(Schema::hasTable('organizational_units'))->toBeTrue()
        ->and(Schema::hasTable('employee_organizational_assignments'))->toBeTrue()
        ->and(Schema::hasTable('employee_supervisors'))->toBeTrue()
        ->and(Schema::hasTable('user_organizational_scopes'))->toBeTrue()
        ->and(Schema::hasTable('connect_organizational_unit_mappings'))->toBeTrue()
        ->and(Schema::hasTable('weekly_team_assignments'))->toBeTrue()
        ->and(Schema::hasTable('teams'))->toBeTrue();
});

it('permite filtrar BuildQualityDashboardAction por organizational_unit_id sin acoplamiento Eloquent', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'P5-QA-1',
        'name' => 'Unidad QA P5',
        'type' => 'unit',
    ]));

    $emp = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
        'employee_id' => $emp->id,
        'organizational_unit_id' => $unit->id,
        'valid_from' => '2026-01-01',
    ]));

    $viewer = User::factory()->create(['is_active' => true]);
    $dashboard = app(BuildQualityDashboardAction::class)->execute([
        'organizational_unit_id' => $unit->id,
    ], $viewer);

    expect($dashboard)->toBeArray();
});
