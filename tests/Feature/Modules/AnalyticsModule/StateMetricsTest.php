<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\Actions\CalculateStateMetricsAction;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\PersonnelModule\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function seedStateMetrics(int $employeeId, string $loginId, array $events): void
{
    Employee::factory()->create(['id' => $employeeId]);

    foreach ($events as $event) {
        [$time, $state] = $event;
        AgentStateTransition::create([
            'agent_login_id' => $loginId,
            'employee_id' => $employeeId,
            'transition_time' => CarbonImmutable::parse($time),
            'agent_state' => $state,
            'reason_code' => $event[2] ?? null,
            'duration' => 0,
        ]);
    }
}

test('state metrics differentiate occupancy variants without artificial zeros', function () {
    // T=300 H=120 W=60 Ready=600 NotReady=60 → login=1140.
    seedStateMetrics(92001, 'qa.metrics.a', [
        ['2026-12-01 08:00:00', 'READY'],
        ['2026-12-01 08:05:00', 'TALKING'],
        ['2026-12-01 08:10:00', 'HOLD'],
        ['2026-12-01 08:12:00', 'TALKING'],
        ['2026-12-01 08:12:06', 'WORK'],
        ['2026-12-01 08:13:06', 'READY'],
        ['2026-12-01 08:18:06', 'NOT_READY', 'BIOPAUSA'],
        ['2026-12-01 08:19:06', 'LOGOUT'],
    ]);

    $metrics = app(CalculateStateMetricsAction::class)->execute(
        92001,
        CarbonImmutable::parse('2026-12-01 00:00:00'),
        CarbonImmutable::parse('2026-12-01 23:59:59'),
    );

    expect($metrics['talking_seconds'])->toBe(300 + 6)
        ->and($metrics['hold_seconds'])->toBe(120)
        ->and($metrics['work_seconds'])->toBe(60)
        ->and($metrics['ready_seconds'])->toBe(300 + 300)
        ->and($metrics['not_ready_seconds'])->toBe(60)
        ->and($metrics['occupancy'])->toBe(round((306 + 120 + 60) / 600 * 100, 2))
        ->and($metrics['call_occupancy'])->toBe(round((306 + 120) / 600 * 100, 2))
        ->and($metrics['call_occupancy'])->toBeLessThan($metrics['occupancy'])
        ->and($metrics['utilization'])->toBe(round(486 / 1146 * 100, 2))
        ->and($metrics['availability'])->toBe(round(600 / 1146 * 100, 2))
        ->and($metrics['disconnections_observed'])->toBe(1)
        ->and($metrics['quality']['ready_missing'])->toBeFalse();
});

test('metrics are null not zero when ready is missing', function () {
    seedStateMetrics(92002, 'qa.metrics.b', [
        ['2026-12-01 08:00:00', 'NOT_READY', 'BIOPAUSA'],
        ['2026-12-01 08:10:00', 'LOGOUT'],
    ]);

    $metrics = app(CalculateStateMetricsAction::class)->execute(
        92002,
        CarbonImmutable::parse('2026-12-01 00:00:00'),
        CarbonImmutable::parse('2026-12-01 23:59:59'),
    );

    expect($metrics['occupancy'])->toBeNull()
        ->and($metrics['call_occupancy'])->toBeNull()
        ->and($metrics['utilization'])->toBe(0.0)
        ->and($metrics['quality']['ready_missing'])->toBeTrue();
});
