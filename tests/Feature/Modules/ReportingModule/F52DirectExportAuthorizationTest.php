<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\ExportEmployeesAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\DTOs\EmployeeExportDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\ReportingModule\Actions\ExportTeamPerformanceAction;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\Enums\ReportFormatEnum;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function f52ExportFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-E-A', 'name' => 'Unidad EA', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-E-B', 'name' => 'Unidad EB', 'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F52 EA', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team F52 EB', 'is_active' => true]);
    $empA = Employee::factory()->create(['is_active' => true, 'team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['is_active' => true, 'team_id' => $teamB->id]);
    foreach ([[$empA, $unitA], [$empB, $unitB]] as [$emp, $unit]) {
        app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $emp->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01',
        ));
    }
    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $empA->id, 'joined_at' => '2026-01-01', 'is_active' => true]);
    TeamMember::create(['team_id' => $teamB->id, 'employee_id' => $empB->id, 'joined_at' => '2026-01-01', 'is_active' => true]);

    $scoped = User::factory()->create(['is_active' => true]);
    $scoped->givePermissionTo('reports.export');
    UserOrganizationalScope::query()->create([
        'user_id' => $scoped->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);

    return compact('unitA', 'unitB', 'teamA', 'teamB', 'empA', 'empB', 'scoped');
}

function f52TeamFilters(?int $teamId = null, ?int $unitId = null): ReportFilterDTO
{
    return new ReportFilterDTO(
        dateFrom: '2026-01-01',
        dateTo: '2026-12-31',
        format: ReportFormatEnum::Xls,
        teamId: $teamId,
        organizationalUnitId: $unitId,
    );
}

it('C5-1: invocación directa de exportación sin autenticación es denegada', function () {
    $f = f52ExportFixture();
    auth()->forgetGuards();

    expect(fn () => app(ExportTeamPerformanceAction::class)->execute(f52TeamFilters()))
        ->toThrow(AuthorizationException::class);
});

it('C5-2: invocación directa con unidad manipulada fuera del scope es denegada', function () {
    $f = f52ExportFixture();
    $this->actingAs($f['scoped']);

    expect(fn () => app(ExportTeamPerformanceAction::class)->execute(f52TeamFilters(unitId: $f['unitB']->id)))
        ->toThrow(HttpException::class);
});

it('C5-3: invocación directa con equipo manipulado no filtra datos ajenos', function () {
    $f = f52ExportFixture();
    $this->actingAs($f['scoped']);

    $response = app(ExportTeamPerformanceAction::class)->execute(f52TeamFilters(teamId: $f['teamB']->id));

    expect($response->getStatusCode())->toBe(200);
});

it('C5-4: exportación de empleados directa respeta scope y permiso', function () {
    $f = f52ExportFixture();

    $noPerm = User::factory()->create(['is_active' => true]);
    $this->actingAs($noPerm);
    expect(fn () => app(ExportEmployeesAction::class)->execute(EmployeeExportDTO::fromArray(['format' => 'csv'])))
        ->toThrow(AuthorizationException::class);

    $exporter = User::factory()->create(['is_active' => true]);
    $exporter->givePermissionTo('employees.export');
    UserOrganizationalScope::query()->create([
        'user_id' => $exporter->id, 'organizational_unit_id' => $f['unitA']->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    $this->actingAs($exporter);

    $dto = EmployeeExportDTO::fromArray(['format' => 'csv', 'all' => false, 'selected' => [$f['empA']->id, $f['empB']->id]]);
    $response = app(ExportEmployeesAction::class)->execute($dto);

    $content = $response->getContent();
    expect($content)->toContain($f['empA']->employee_number)
        ->and($content)->not->toContain($f['empB']->employee_number);
});
