<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\ReportingModule\Actions\ExportAgentPerformanceAction;
use App\Modules\ReportingModule\Actions\FetchReportDataAction;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\Enums\ReportFormatEnum;
use App\Modules\WfmModule\Models\DailyOperatorReport;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('F4.3-1: FetchReportDataAction y ExportAgentPerformanceAction aplican alcance organizacional y bloquean usuarios sin scope', function () {
    Permission::firstOrCreate(['name' => 'reports.performance.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'reports.performance.agent.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'reports.export', 'guard_name' => 'web']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F43-UA',
        'name' => 'Unidad Rep A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F43-UB',
        'name' => 'Unidad Rep B',
        'type' => 'unit',
    ]));

    $empA = Employee::factory()->create(['first_name' => 'RepAgentA', 'is_active' => true]);
    $empB = Employee::factory()->create(['first_name' => 'RepAgentB', 'is_active' => true]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empA->id,
        organizationalUnitId: $unitA->id,
        validFrom: '2026-01-01',
    ));
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $empB->id,
        organizationalUnitId: $unitB->id,
        validFrom: '2026-01-01',
    ));

    DailyOperatorReport::create([
        'employee_id' => $empA->id,
        'report_date' => '2026-01-15',
        'handled_calls' => 15,
        'talk_seconds' => 300,
    ]);
    DailyOperatorReport::create([
        'employee_id' => $empB->id,
        'report_date' => '2026-01-15',
        'handled_calls' => 25,
        'talk_seconds' => 500,
    ]);

    // Usuario sin scope -> 403 en preview y export
    $unscopedUser = User::factory()->create(['is_active' => true]);
    $unscopedUser->givePermissionTo(['reports.performance.view', 'reports.performance.agent.view', 'reports.export']);
    $this->actingAs($unscopedUser);

    $dto = new ReportFilterDTO(dateFrom: '2026-01-01', dateTo: '2026-01-31', format: ReportFormatEnum::Xls);
    expect(fn () => app(FetchReportDataAction::class)->execute('performance', 'agent', $dto))->toThrow(HttpException::class)
        ->and(fn () => app(ExportAgentPerformanceAction::class)->execute($dto))->toThrow(HttpException::class);

    // Usuario con scope en unitA -> solo ve empA
    $scopedUser = User::factory()->create(['is_active' => true]);
    $scopedUser->givePermissionTo(['reports.performance.view', 'reports.performance.agent.view', 'reports.export']);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedUser->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]);
    $this->actingAs($scopedUser);

    $preview = app(FetchReportDataAction::class)->execute('performance', 'agent', $dto);
    expect($preview->rows->pluck('employeeId')->all())->toBe([$empA->id]);

    // Intentar filtrar explícitamente unitB -> 403
    $forbiddenDto = new ReportFilterDTO(
        dateFrom: '2026-01-01',
        dateTo: '2026-01-31',
        format: ReportFormatEnum::Xls,
        organizationalUnitId: $unitB->id,
    );
    expect(fn () => app(FetchReportDataAction::class)->execute('performance', 'agent', $forbiddenDto))->toThrow(HttpException::class);
});

it('F4.3-2: Reporting preserva atribución histórica en el período tras transferencia organizacional', function () {
    Permission::firstOrCreate(['name' => 'reports.performance.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'reports.performance.agent.view', 'guard_name' => 'web']);

    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F43-HIST-A',
        'name' => 'Unidad Hist Rep A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F43-HIST-B',
        'name' => 'Unidad Hist Rep B',
        'type' => 'unit',
    ]));

    $emp = Employee::factory()->create(['is_active' => true]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $emp->id,
        organizationalUnitId: $unitA->id,
        validFrom: '2026-01-01',
    ));
    app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $emp->id,
        organizationalUnitId: $unitB->id,
        validFrom: '2026-02-01',
        reason: 'Traslado F4.3',
    ));

    DailyOperatorReport::create(['employee_id' => $emp->id, 'report_date' => '2026-01-20', 'handled_calls' => 10]);
    DailyOperatorReport::create(['employee_id' => $emp->id, 'report_date' => '2026-02-20', 'handled_calls' => 20]);

    $userA = User::factory()->create(['is_active' => true]);
    $userA->givePermissionTo(['reports.performance.view', 'reports.performance.agent.view']);
    UserOrganizationalScope::query()->create([
        'user_id' => $userA->id,
        'organizational_unit_id' => $unitA->id,
        'include_descendants' => false,
        'valid_from' => '2026-01-01',
    ]);

    $this->actingAs($userA);

    $janPreview = app(FetchReportDataAction::class)->execute('performance', 'agent', new ReportFilterDTO(
        dateFrom: '2026-01-01',
        dateTo: '2026-01-31',
        format: ReportFormatEnum::Pdf,
    ));
    $febPreview = app(FetchReportDataAction::class)->execute('performance', 'agent', new ReportFilterDTO(
        dateFrom: '2026-02-01',
        dateTo: '2026-02-28',
        format: ReportFormatEnum::Pdf,
    ));

    expect($janPreview->rows->pluck('employeeId')->all())->toBe([$emp->id])
        ->and($febPreview->rows)->toBeEmpty();
});
