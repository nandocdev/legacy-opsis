<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\Actions\DetectDataQualityAction;
use App\Modules\ConnectModule\Models\AgentCallPerformance;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\PersonnelModule\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function seedQualitySample(): void
{
    $emp = Employee::factory()->create();

    AgentStateTransition::create([
        'agent_login_id' => 'qa.dq.1', 'employee_id' => $emp->id,
        'transition_time' => CarbonImmutable::parse('2026-12-07 08:00:00'),
        'agent_state' => 'BREAK_X', 'duration' => 0,
    ]);
    AgentStateTransition::create([
        'agent_login_id' => 'qa.dq.2', 'employee_id' => $emp->id,
        'transition_time' => CarbonImmutable::parse('2026-12-07 08:00:00'),
        'agent_state' => 'READY', 'duration' => 0,
    ]);
    AgentCallPerformance::create([
        'agent_login_id' => 'qa.dq.2', 'employee_id' => $emp->id,
        'start_time' => CarbonImmutable::parse('2026-12-07 09:00:00'),
        'end_time' => CarbonImmutable::parse('2026-12-07 08:59:00'),
        'total_duration' => 100, 'talk_time' => 10, 'hold_time' => 0, 'work_time' => 0,
        'csq_name' => null, 'call_type' => 'Weird',
    ]);
}

test('quality detection flags documented controls without modifying data', function () {
    seedQualitySample();

    $before = AgentStateTransition::count() + AgentCallPerformance::count();

    $report = app(DetectDataQualityAction::class)->execute(
        CarbonImmutable::parse('2026-12-07 00:00:00'),
        CarbonImmutable::parse('2026-12-07 23:59:59'),
    );

    $byControl = collect($report)->keyBy('control');

    expect($byControl['unknown_state']['issues'])->toBe(1)
        ->and($byControl['invalid_call_dates']['issues'])->toBe(1)
        ->and($byControl['unknown_call_type']['issues'])->toBe(1)
        ->and($byControl['unidentified_queue']['issues'])->toBe(1)
        ->and($byControl['incomplete_sessions']['issues'])->toBe(2)
        ->and($byControl['duplicated_transitions']['issues'])->toBe(0);

    // Solo lectura: nada creado ni borrado.
    expect(AgentStateTransition::count() + AgentCallPerformance::count())->toBe($before);
});

test('clean range reports zero issues', function () {
    $emp = Employee::factory()->create();

    AgentStateTransition::create([
        'agent_login_id' => 'qa.dq.clean', 'employee_id' => $emp->id,
        'transition_time' => CarbonImmutable::parse('2026-12-08 08:00:00'),
        'agent_state' => 'READY', 'duration' => 0,
    ]);
    AgentStateTransition::create([
        'agent_login_id' => 'qa.dq.clean', 'employee_id' => $emp->id,
        'transition_time' => CarbonImmutable::parse('2026-12-08 08:15:00'),
        'agent_state' => 'LOGOUT', 'duration' => 0,
    ]);

    $report = app(DetectDataQualityAction::class)->execute(
        CarbonImmutable::parse('2026-12-08 00:00:00'),
        CarbonImmutable::parse('2026-12-08 23:59:59'),
    );

    expect(collect($report)->sum('issues'))->toBe(0);
});
