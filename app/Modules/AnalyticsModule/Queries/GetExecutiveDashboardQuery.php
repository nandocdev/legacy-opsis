<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Queries;

use App\Modules\AnalyticsModule\DTOs\BiFilterDTO;
use App\Modules\AnalyticsModule\DTOs\ExecutiveDashboardResult;
use App\Modules\AnalyticsModule\Models\DailyKpi;

/**
 * Indicadores generales del Contact Center (Q1, BI-FUN-001). Solo lectura
 * sobre daily_kpis. Comparación contra período equivalente anterior de
 * igual longitud. Métricas bloqueadas se listan, no se calculan.
 */
final class GetExecutiveDashboardQuery
{
    public function execute(BiFilterDTO $f): ExecutiveDashboardResult
    {
        $f->validate();

        $current = $this->aggregate($f->dateFrom, $f->dateTo, $f);

        if ($current['days'] === 0) {
            return ExecutiveDashboardResult::empty('Sin agregados procesados en el período.');
        }

        $comparison = null;

        if ($f->comparePrevious) {
            $length = (int) ((strtotime($f->dateTo) - strtotime($f->dateFrom)) / 86400) + 1;
            $prevTo = date('Y-m-d', strtotime($f->dateFrom.' -1 day'));
            $prevFrom = date('Y-m-d', strtotime($prevTo.' -'.($length - 1).' days'));
            $previous = $this->aggregate($prevFrom, $prevTo, $f);
            $comparison = [
                'period' => ['from' => $prevFrom, 'to' => $prevTo],
                'kpis' => $previous['kpis'],
                'deltaPct' => $this->deltas($current['kpis'], $previous['kpis']),
            ];
        }

        return new ExecutiveDashboardResult(
            kpis: $current['kpis'],
            byQueue: $this->byGranularity($f, 'queue'),
            byUnit: $this->byGranularity($f, 'unit'),
            evolution: $this->evolution($f),
            comparison: $comparison,
            dataQuality: [
                'freshness' => $current['freshness'],
                'complete' => $current['freshness'] === $f->dateTo,
                'reason' => $current['freshness'] === $f->dateTo ? null : 'Último día procesado anterior al fin del período.',
            ],
            blockedMetrics: ['skill', 'transfers', 'abandonRate', 'callsPerHour'],
        );
    }

    /**
     * @return array{kpis: array<string, int|float|null>, days: int, freshness: ?string}
     */
    private function aggregate(string $from, string $to, BiFilterDTO $f): array
    {
        $rows = DailyKpi::where('granularity', 'global')
            ->whereBetween('evaluation_date', [$from, $to])
            ->when($f->organizationalUnitId !== null, fn ($q) => $q->where('organizational_unit_id', $f->organizationalUnitId))
            ->get();

        if ($rows->isEmpty()) {
            // Sin global: agrega employee como respaldo (misma definición).
            $rows = DailyKpi::where('granularity', 'employee')
                ->whereBetween('evaluation_date', [$from, $to])
                ->when($f->organizationalUnitId !== null, fn ($q) => $q->where('organizational_unit_id', $f->organizationalUnitId))
                ->get();
        }

        $talk = (int) $rows->sum('total_talk_seconds');
        $hold = (int) $rows->sum('total_hold_seconds');
        $wrap = (int) $rows->sum('total_wrap_seconds');
        $ready = (int) $rows->sum('total_ready_seconds');
        $login = (int) $rows->sum('total_login_seconds');
        $calls = (int) $rows->sum('total_calls');
        $productive = $talk + $hold + $wrap;

        return [
            'kpis' => [
                'totalCalls' => $calls,
                'answeredCalls' => $calls,
                'ahtSeconds' => $calls > 0 ? round(($talk + $hold + $wrap) / $calls, 2) : null,
                'occupancy' => $ready > 0 ? round($productive / $ready * 100, 2) : null,
                'utilization' => $login > 0 ? round($productive / $login * 100, 2) : null,
                'availability' => $login > 0 ? round($ready / $login * 100, 2) : null,
                'activeAgents' => $rows->where('granularity', 'employee')->pluck('dim_employee_id')->unique()->count(),
                'loginSeconds' => $login,
            ],
            'days' => $rows->pluck('evaluation_date')->unique()->count(),
            'freshness' => $rows->max('evaluation_date'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function byGranularity(BiFilterDTO $f, string $granularity): array
    {
        return DailyKpi::where('granularity', $granularity)
            ->whereBetween('evaluation_date', [$f->dateFrom, $f->dateTo])
            ->when($f->organizationalUnitId !== null, fn ($q) => $q->where('organizational_unit_id', $f->organizationalUnitId))
            ->get()
            ->groupBy(fn ($kpi) => $granularity === 'queue' ? $kpi->dim_queue_id : $kpi->organizational_unit_id)
            ->map(fn ($rows, $key) => [
                'id' => $key,
                'totalCalls' => (int) $rows->sum('total_calls'),
                'ahtSeconds' => ($calls = (int) $rows->sum('total_calls')) > 0
                    ? round(((int) $rows->sum('total_talk_seconds') + (int) $rows->sum('total_hold_seconds') + (int) $rows->sum('total_wrap_seconds')) / $calls, 2)
                    : null,
                'occupancy' => ($ready = (int) $rows->sum('total_ready_seconds')) > 0
                    ? round(((int) $rows->sum('total_talk_seconds') + (int) $rows->sum('total_hold_seconds') + (int) $rows->sum('total_wrap_seconds')) / $ready * 100, 2)
                    : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function evolution(BiFilterDTO $f): array
    {
        return DailyKpi::where('granularity', 'global')
            ->whereBetween('evaluation_date', [$f->dateFrom, $f->dateTo])
            ->orderBy('evaluation_date')
            ->get(['evaluation_date', 'total_calls', 'aht_seconds', 'occupancy', 'utilization', 'total_ready_seconds', 'total_login_seconds'])
            ->map(fn ($kpi) => [
                'date' => $kpi->evaluation_date,
                'totalCalls' => (int) $kpi->total_calls,
                'ahtSeconds' => $kpi->aht_seconds !== null ? (float) $kpi->aht_seconds : null,
                'occupancy' => $kpi->occupancy !== null ? (float) $kpi->occupancy : null,
                'utilization' => $kpi->utilization !== null ? (float) $kpi->utilization : null,
                // availability no persiste en daily_kpis: se deriva por fila.
                'availability' => ((int) $kpi->total_login_seconds) > 0
                    ? round((int) $kpi->total_ready_seconds / (int) $kpi->total_login_seconds * 100, 2)
                    : null,
            ])
            ->all();
    }

    /**
     * @param  array<string, int|float|null>  $current
     * @param  array<string, int|float|null>  $previous
     * @return array<string, float|null>
     */
    private function deltas(array $current, array $previous): array
    {
        $out = [];

        foreach ($current as $key => $value) {
            $prev = $previous[$key] ?? null;
            $out[$key] = ($value === null || $prev === null || $prev == 0)
                ? null
                : round(((float) $value - (float) $prev) / (float) $prev * 100, 2);
        }

        return $out;
    }
}
