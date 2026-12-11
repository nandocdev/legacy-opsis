<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\AnalyticsModule;

use App\Modules\AnalyticsModule\Actions\CalculateDailyKpisAction;
use App\Modules\AnalyticsModule\Models\DailyKpi;
use App\Modules\OperationsModule\Models\AgentIntervalMetric;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function seedIntervalKpis(string $date, int $teamId, array $agents): void
{
    foreach ($agents as [$employeeId, $talk, $hold, $wrap, $ready, $notReady, $calls]) {
        Employee::factory()->create(['id' => $employeeId, 'team_id' => $teamId, 'is_active' => true]);

        AgentIntervalMetric::create([
            'employee_id' => $employeeId,
            'interval_start' => CarbonImmutable::parse("{$date} 08:00:00"),
            'interval_end' => CarbonImmutable::parse("{$date} 08:15:00"),
            'talk_seconds' => $talk,
            'hold_seconds' => $hold,
            'ready_seconds' => $ready,
            'not_ready_seconds' => $notReady,
            'wrap_seconds' => $wrap,
            'calls_handled' => $calls,
            'aht_seconds' => $calls > 0 ? round(($talk + $hold + $wrap) / $calls, 2) : 0,
            'occupancy' => 0,
            'utilization' => 0,
            'adherence' => 80,
        ]);
    }
}

test('team aggregation recomputes rates from totals not averages', function () {
    $date = '2026-12-06';
    $team = Team::factory()->create();

    // Agente grande: T=3600 H=0 W=0 Ready=3600 (occ 100). Agente chico: T=60 H=0 W=0 Ready=600 (occ 10).
    seedIntervalKpis($date, $team->id, [
        [93001, 3600, 0, 0, 3600, 0, 60],
        [93002, 60, 0, 0, 600, 0, 2],
    ]);

    app(CalculateDailyKpisAction::class)->execute(CarbonImmutable::parse($date));

    $teamKpi = DailyKpi::where('evaluation_date', $date)->where('granularity', 'team')->first();

    expect($teamKpi)->not->toBeNull()
        // Componentes: (3660/4200)*100 = 87.14, no el promedio simple (100+10)/2 = 55.
        ->and((float) $teamKpi->occupancy)->toBe(round(3660 / 4200 * 100, 2))
        ->and($teamKpi->total_calls)->toBe(62)
        // AHT ponderado: 3660/62 = 59.03, no el promedio de AHTs individuales.
        ->and((float) $teamKpi->aht_seconds)->toBe(round(3660 / 62, 2));
});
