<?php

declare(strict_types=1);

use App\Modules\AnalyticsModule\Actions\CalculateDailyKpisAction;
use App\Modules\AnalyticsModule\Jobs\RefreshDataMartJob;
use App\Modules\AnalyticsModule\Models\DailyKpi;
use App\Modules\AnalyticsModule\Models\EmployeeSnapshot;
use App\Modules\ConnectModule\Models\AgentCallPerformance;
use App\Modules\OperationsModule\Models\AgentIntervalMetric;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

it('F4.1-1: RefreshDataMartJob es idempotente en doble ejecución y preserva atribución histórica tras transferencia', function () {
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F41-UA',
        'name' => 'Unidad F41 A',
        'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F41-UB',
        'name' => 'Unidad F41 B',
        'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F41 A', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team F41 B', 'is_active' => true]);

    $emp = Employee::factory()->create(['team_id' => $teamB->id, 'is_active' => true]);

    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $emp->id,
        organizationalUnitId: $unitA->id,
        validFrom: '2026-01-01',
    ));
    app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $emp->id,
        organizationalUnitId: $unitB->id,
        validFrom: '2026-02-01',
        reason: 'Traslado F4.1',
    ));

    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $emp->id, 'joined_at' => '2026-01-01', 'left_at' => '2026-01-31', 'is_active' => false]);
    TeamMember::create(['team_id' => $teamB->id, 'employee_id' => $emp->id, 'joined_at' => '2026-02-01', 'is_active' => true]);

    $janCall = AgentCallPerformance::create([
        'agent_login_id' => 'agent-f41',
        'employee_id' => $emp->id,
        'start_time' => '2026-01-15 10:00:00',
        'talk_time' => 120,
        'hold_time' => 10,
        'work_time' => 15,
    ]);
    $febCall = AgentCallPerformance::create([
        'agent_login_id' => 'agent-f41',
        'employee_id' => $emp->id,
        'start_time' => '2026-02-15 10:00:00',
        'talk_time' => 90,
        'hold_time' => 5,
        'work_time' => 10,
    ]);

    AgentIntervalMetric::create([
        'employee_id' => $emp->id,
        'interval_start' => '2026-01-15 10:00:00',
        'interval_end' => '2026-01-15 10:15:00',
        'talk_seconds' => 120,
        'calls_handled' => 1,
    ]);

    $job = new RefreshDataMartJob(
        CarbonImmutable::parse('2026-01-01')->startOfDay(),
        CarbonImmutable::parse('2026-02-28')->endOfDay(),
    );

    // Ejecutar dos veces para validar idempotencia y ausencia de duplicados
    $job->handle();
    $job->handle();

    expect(DB::table('dim_organizational_unit')->whereIn('organizational_unit_id', [$unitA->id, $unitB->id])->count())->toBe(2)
        ->and(DB::table('dim_employee')->where('employee_id', $emp->id)->value('organizational_unit_id'))->toBe($unitB->id)
        ->and(DB::table('fact_calls')->where('source_call_id', $janCall->id)->count())->toBe(1)
        ->and(DB::table('fact_calls')->where('source_call_id', $janCall->id)->value('organizational_unit_id'))->toBe($unitA->id)
        ->and(DB::table('fact_calls')->where('source_call_id', $janCall->id)->value('dim_team_id'))->toBe($teamA->id)
        ->and(DB::table('fact_calls')->where('source_call_id', $febCall->id)->value('organizational_unit_id'))->toBe($unitB->id)
        ->and(DB::table('fact_calls')->where('source_call_id', $febCall->id)->value('dim_team_id'))->toBe($teamB->id)
        ->and(DB::table('fact_agent_interval')->where('dim_employee_id', $emp->id)->count())->toBe(1);
});

it('F4.1-2: CalculateDailyKpisAction incluye empleados inactivos con actividad histórica y agrega por unidad de forma idempotente', function () {
    $unit = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F41-KPI-U',
        'name' => 'Unidad KPI F41',
        'type' => 'unit',
    ]));

    $inactiveEmp = Employee::factory()->create(['is_active' => false]);
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
        employeeId: $inactiveEmp->id,
        organizationalUnitId: $unit->id,
        validFrom: '2026-01-01',
    ));

    AgentIntervalMetric::create([
        'employee_id' => $inactiveEmp->id,
        'interval_start' => '2026-01-10 09:00:00',
        'interval_end' => '2026-01-10 09:15:00',
        'talk_seconds' => 300,
        'ready_seconds' => 600,
        'calls_handled' => 3,
        'occupancy' => 33.33,
        'utilization' => 100.00,
        'adherence' => 95.00,
    ]);

    $action = app(CalculateDailyKpisAction::class);
    $date = CarbonImmutable::parse('2026-01-10');

    // Doble ejecución idempotente
    $res1 = $action->execute($date);
    $res2 = $action->execute($date);

    expect($res1['employees'])->toBe(1)
        ->and($res1['units'])->toBe(1)
        ->and($res1['global'])->toBe(1)
        ->and($res2['employees'])->toBe(1)
        ->and(DailyKpi::where('evaluation_date', '2026-01-10')->where('granularity', 'employee')->count())->toBe(1)
        ->and(DailyKpi::where('evaluation_date', '2026-01-10')->where('granularity', 'unit')->where('organizational_unit_id', $unit->id)->count())->toBe(1)
        ->and(DailyKpi::where('evaluation_date', '2026-01-10')->where('granularity', 'global')->count())->toBe(1);
});

it('F4.1-3: EmployeeSnapshot SCD2 preserva versiones históricas sin alterar valid_from al cerrar versión previa', function () {
    $team1 = Team::create(['name' => 'Team Snap 1', 'is_active' => true]);
    $team2 = Team::create(['name' => 'Team Snap 2', 'is_active' => true]);
    $emp = Employee::factory()->create(['team_id' => $team1->id, 'is_active' => true]);

    $emp->update(['team_id' => $team2->id]);

    $snapshots = EmployeeSnapshot::where('employee_id', $emp->id)->orderBy('valid_from')->get();
    expect($snapshots)->toHaveCount(2)
        ->and($snapshots->where('is_current', true)->count())->toBe(1)
        ->and($snapshots->where('is_current', true)->first()->valid_from->toDateString())->toBe(now()->toDateString());
});
