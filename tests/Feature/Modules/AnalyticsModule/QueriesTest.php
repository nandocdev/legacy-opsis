<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\DTOs\BiFilterDTO;
use App\Modules\AnalyticsModule\Models\DailyKpi;
use App\Modules\AnalyticsModule\Queries\GetExecutiveDashboardQuery;
use App\Modules\AnalyticsModule\Queries\GetStateDistributionQuery;
use App\Modules\ConnectModule\Models\AgentStateTransition;
use App\Modules\PersonnelModule\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function seedQuerySample(int $employeeId, string $loginId): void
{
    Employee::factory()->create(['id' => $employeeId]);

    foreach ([
        ['2026-12-09 08:00:00', 'READY', null],
        ['2026-12-09 08:05:00', 'TALKING', null],
        ['2026-12-09 08:10:00', 'WORK', null],
        ['2026-12-09 08:11:00', 'READY', null],
        ['2026-12-09 08:16:00', 'NOT_READY', 'BIOPAUSA'],
        ['2026-12-09 08:17:00', 'LOGOUT', null],
    ] as [$time, $state, $reason]) {
        AgentStateTransition::create([
            'agent_login_id' => $loginId,
            'employee_id' => $employeeId,
            'transition_time' => CarbonImmutable::parse($time),
            'agent_state' => $state,
            'reason_code' => $reason,
            'duration' => 0,
        ]);
    }
}

test('state distribution for employee matches reconstructed deltas', function () {
    seedQuerySample(94001, 'qa.q.1');

    $result = app(GetStateDistributionQuery::class)->execute(
        new BiFilterDTO(dateFrom: '2026-12-09', dateTo: '2026-12-09', employeeId: 94001)
    );

    expect($result->dataAvailable)->toBeTrue()
        ->and($result->buckets['READY'])->toBe(300 + 300)
        ->and($result->buckets['TALKING'])->toBe(300)
        ->and($result->buckets['WORK'])->toBe(60)
        ->and($result->buckets['NOT_READY'])->toBe(60)
        ->and($result->sessions)->toHaveCount(1)
        ->and($result->disconnections['observed'])->toBe(1)
        ->and($result->disconnections['unexpected'])->toBeNull()
        ->and(collect($result->byReason)->firstWhere('reasonCode', 'BIOPAUSA')['events'])->toBe(1);
});

test('state distribution reports unavailable without data', function () {
    $result = app(GetStateDistributionQuery::class)->execute(
        new BiFilterDTO(dateFrom: '2026-12-09', dateTo: '2026-12-09', employeeId: 999999)
    );

    expect($result->dataAvailable)->toBeFalse();
});

test('executive dashboard aggregates globals with previous comparison', function () {
    foreach (['2026-12-01' => 100, '2026-12-02' => 200, '2026-12-03' => 300] as $date => $calls) {
        DailyKpi::create([
            'evaluation_date' => $date, 'granularity' => 'global',
            'total_calls' => $calls, 'total_talk_seconds' => $calls * 60,
            'total_hold_seconds' => 0, 'total_wrap_seconds' => 0,
            'total_ready_seconds' => $calls * 120, 'total_login_seconds' => $calls * 180,
        ]);
    }
    foreach (['2026-11-28' => 50, '2026-11-29' => 50, '2026-11-30' => 50] as $date => $calls) {
        DailyKpi::create([
            'evaluation_date' => $date, 'granularity' => 'global',
            'total_calls' => $calls, 'total_talk_seconds' => $calls * 60,
            'total_hold_seconds' => 0, 'total_wrap_seconds' => 0,
            'total_ready_seconds' => $calls * 120, 'total_login_seconds' => $calls * 180,
        ]);
    }

    $result = app(GetExecutiveDashboardQuery::class)->execute(
        new BiFilterDTO(dateFrom: '2026-12-01', dateTo: '2026-12-03', comparePrevious: true)
    );

    expect($result->kpis['totalCalls'])->toBe(600)
        ->and($result->kpis['ahtSeconds'])->toBe(60.0)
        ->and($result->kpis['occupancy'])->toBe(50.0)
        ->and(count($result->evolution))->toBe(3)
        ->and($result->comparison['kpis']['totalCalls'])->toBe(150)
        ->and($result->comparison['deltaPct']['totalCalls'])->toBe(300.0)
        ->and($result->blockedMetrics)->toContain('abandonRate');
});

test('executive dashboard reports empty without aggregates', function () {
    $result = app(GetExecutiveDashboardQuery::class)->execute(
        new BiFilterDTO(dateFrom: '2026-01-01', dateTo: '2026-01-02')
    );

    expect($result->kpis['totalCalls'])->toBeNull()
        ->and($result->dataQuality['complete'])->toBeFalse();
});

test('filter dto rejects invalid ranges', function () {
    expect(fn () => (new BiFilterDTO(dateFrom: '2026-12-03', dateTo: '2026-12-01'))->validate())
        ->toThrow(\InvalidArgumentException::class);
});
