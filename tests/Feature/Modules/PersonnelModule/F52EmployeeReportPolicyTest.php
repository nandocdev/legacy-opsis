<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Policies\EmployeePolicy;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\Enums\ReportFormatEnum;
use App\Modules\ReportingModule\Policies\ReportPolicy;
use Symfony\Component\HttpKernel\Exception\HttpException;

function f52PolicyFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-P-A', 'name' => 'Unidad PA', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-P-B', 'name' => 'Unidad PB', 'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F52 PA', 'is_active' => true]);
    $agentA = Employee::factory()->create(['is_active' => true, 'team_id' => $teamA->id]);
    $agentB = Employee::factory()->create(['is_active' => true, 'team_id' => $teamA->id]);
    foreach ([[$agentA, $unitA], [$agentB, $unitB]] as [$emp, $unit]) {
        app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $emp->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01',
        ));
    }

    $supUser = User::factory()->create(['is_active' => true]);
    $supUser->assignRole('supervisor');
    $supEmp = Employee::factory()->create(['is_active' => true, 'user_id' => $supUser->id, 'team_id' => $teamA->id]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $supEmp->id, organizationalUnitId: $unitA->id, validFrom: '2026-01-01',
    ));

    return compact('unitA', 'unitB', 'teamA', 'agentA', 'agentB', 'supUser', 'supEmp');
}

it('C4-1: viewPerformance no se otorga por rol del mismo equipo sin scope', function () {
    $f = f52PolicyFixture();
    $policy = app(EmployeePolicy::class);

    // Mismo equipo (team_id) pero el agente B está adscrito a otra unidad.
    expect($policy->viewPerformance($f['supUser'], $f['agentB']))->toBeFalse();
    expect($policy->viewPerformance($f['supUser'], $f['agentA']))->toBeFalse();
});

it('C4-2: viewPerformance respeta permiso global y scope organizacional', function () {
    $f = f52PolicyFixture();
    $policy = app(EmployeePolicy::class);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('admin');
    expect($policy->viewPerformance($admin, $f['agentB']))->toBeTrue();

    $viewer = User::factory()->create(['is_active' => true]);
    $viewer->givePermissionTo('employees.view.others');
    UserOrganizationalScope::query()->create([
        'user_id' => $viewer->id, 'organizational_unit_id' => $f['unitA']->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);

    expect($policy->viewPerformance($viewer, $f['agentA']))->toBeTrue();
    expect($policy->viewPerformance($viewer, $f['agentB']))->toBeFalse();
});

it('C4-3: delete y forceDelete no usan el equipo como sustituto del scope', function () {
    $f = f52PolicyFixture();
    $policy = app(EmployeePolicy::class);

    $deleter = User::factory()->create(['is_active' => true]);
    $deleter->givePermissionTo(['employees.delete.others', 'employees.force_delete.others']);
    $deleterEmp = Employee::factory()->create(['is_active' => true, 'user_id' => $deleter->id, 'team_id' => $f['teamA']->id]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $deleterEmp->id, organizationalUnitId: $f['unitA']->id, validFrom: '2026-01-01',
    ));

    // Mismo team_id que agentB, pero agentB está en otra unidad y no hay scope.
    expect($policy->delete($deleter, $f['agentB']))->toBeFalse();
    expect($policy->forceDelete($deleter, $f['agentB']))->toBeFalse();

    UserOrganizationalScope::query()->create([
        'user_id' => $deleter->id, 'organizational_unit_id' => $f['unitB']->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    expect($policy->delete($deleter, $f['agentB']))->toBeTrue();
    expect($policy->forceDelete($deleter, $f['agentB']))->toBeTrue();
});

it('C4-4: reportes aplican scope sin filtrar datos ajenos; global por rol queda documentado', function () {
    $f = f52PolicyFixture();
    $policy = app(ReportPolicy::class);

    // Acceso global por rol (admin/wfm/director/chief/coordinator): diseño vigente
    // preservado en F5.2.1 por compatibilidad con 39 pruebas establecidas; su retiro
    // requiere migración de scopes y pertenece a F5.4. Se fija el comportamiento seguro:
    $chief = User::factory()->create(['is_active' => true]);
    $chief->assignRole('chief');
    expect($policy->viewAll($chief))->toBeTrue();

    // Usuario con scope: unidad manipulada fuera del alcance → 403.
    $viewer = User::factory()->create(['is_active' => true]);
    $viewer->givePermissionTo('reports.performance.team.view');
    UserOrganizationalScope::query()->create([
        'user_id' => $viewer->id, 'organizational_unit_id' => $f['unitA']->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    expect($policy->viewAll($viewer))->toBeFalse();
    expect($policy->accessibleOrganizationalUnitIds($viewer))->toBe([$f['unitA']->id]);

    $filters = new ReportFilterDTO(
        dateFrom: '2026-01-01', dateTo: '2026-01-31', format: ReportFormatEnum::Pdf,
        organizationalUnitId: $f['unitB']->id,
    );
    expect(fn () => $policy->scopeFilters($viewer, $filters))->toThrow(HttpException::class);
});
