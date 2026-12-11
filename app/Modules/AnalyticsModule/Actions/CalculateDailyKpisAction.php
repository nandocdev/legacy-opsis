<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\Actions;

use App\Modules\AnalyticsModule\Models\AnalyticsProcessingRun;
use App\Modules\AnalyticsModule\Models\DailyKpi;
use App\Modules\AnalyticsModule\Models\ForecastAccuracy;
use App\Modules\AnalyticsModule\Models\HistoricalShrinkage;
use App\Modules\ConnectModule\Enums\ContactDisposition;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\OperationsModule\Models\AgentDailyMetric;
use App\Modules\OperationsModule\Models\AgentIntervalMetric;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\QualityModule\Models\Evaluation;
use App\Shared\Support\Metrics\CapacityMetrics;
use App\Shared\Support\Metrics\RealtimeMetrics;
use App\Shared\Support\Metrics\ServiceQualityMetrics;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CalculateDailyKpisAction
{
    /**
     * Consolida KPIs del día en las 4 granularidades.
     *
     * Propiedad del run (addendum A2): sin run recibido crea el propio
     * (process_type=daily-kpis); con run recibido registra su resultado
     * secundario en él sin crear ejecuciones anidadas.
     */
    public function execute(CarbonInterface $date, ?AnalyticsProcessingRun $run = null, ?string $triggeredBy = 'scheduler'): array
    {
        $dateStr = $date->toDateString();
        $result = ['employees' => 0, 'teams' => 0, 'units' => 0, 'global' => 0];

        $ownRun = $run ?? AnalyticsProcessingRun::start('daily-kpis', $date, $date, $triggeredBy);

        try {
            DB::transaction(function () use ($date, $dateStr, &$result) {
                $activeIds = Employee::where('is_active', true)->pluck('id')->all();
                $intervalIds = AgentIntervalMetric::whereDate('interval_start', $dateStr)->pluck('employee_id')->all();
                $dailyIds = AgentDailyMetric::whereDate('metric_date', $dateStr)->pluck('employee_id')->all();
                $callIds = CallRecord::whereDate('ivr_started_at', $dateStr)->whereNotNull('employee_id')->pluck('employee_id')->all();
                $evalIds = Evaluation::whereDate('dteval', $dateStr)->whereNotNull('employee_id')->pluck('employee_id')->all();

                $targetEmployeeIds = array_values(array_unique(array_map('intval', array_merge(
                    $activeIds,
                    $intervalIds,
                    $dailyIds,
                    $callIds,
                    $evalIds,
                ))));

                $employees = Employee::whereIn('id', $targetEmployeeIds === [] ? [0] : $targetEmployeeIds)->get();

                $employeeKpis = collect();

                foreach ($employees as $employee) {
                    $unitId = EmployeeOrganizationalAssignment::query()
                        ->where('employee_id', $employee->id)
                        ->activeAt($dateStr)
                        ->value('organizational_unit_id');

                    $teamId = TeamMember::query()
                        ->where('employee_id', $employee->id)
                        ->whereDate('joined_at', '<=', $dateStr)
                        ->where(static function ($q) use ($dateStr): void {
                            $q->whereNull('left_at')
                                ->orWhereDate('left_at', '>', $dateStr);
                        })
                        ->orderByDesc('joined_at')
                        ->orderByDesc('id')
                        ->value('team_id') ?? $employee->team_id;

                    $kpi = $this->calculateEmployeeKpi(
                        (int) $employee->id,
                        $teamId !== null ? (int) $teamId : null,
                        $unitId !== null ? (int) $unitId : null,
                        $date
                    );
                    if ($kpi !== null) {
                        $employeeKpis->push($kpi);
                        $result['employees']++;
                    }
                }

                $teamKpis = $this->aggregateByTeam($employeeKpis, $dateStr);
                $result['teams'] = count($teamKpis);

                $unitKpis = $this->aggregateByUnit($employeeKpis, $dateStr);
                $result['units'] = count($unitKpis);

                $globalKpi = $this->calculateGlobal($employeeKpis, $dateStr);
                if ($globalKpi) {
                    $result['global'] = 1;
                }
            });
        } catch (\Throwable $e) {
            if ($run === null) {
                $ownRun->fail(substr($e->getMessage(), 0, 2000));
            }

            throw $e;
        }

        if ($run === null) {
            $ownRun->finish([
                'records_created' => $result['employees'] + $result['teams'] + $result['units'] + $result['global'],
                'parameters' => ['date' => $dateStr],
            ]);
        } else {
            $run->update([
                'parameters' => array_merge($run->parameters ?? [], ['daily_kpis' => $result]),
            ]);
        }

        return $result;
    }

    private function calculateEmployeeKpi(int $employeeId, ?int $teamId, ?int $organizationalUnitId, CarbonInterface $date): ?DailyKpi
    {
        $dateStr = $date->toDateString();

        $intervalMetrics = AgentIntervalMetric::where('employee_id', $employeeId)
            ->whereDate('interval_start', $dateStr)
            ->get();

        $dailyMetric = AgentDailyMetric::where('employee_id', $employeeId)
            ->whereDate('metric_date', $dateStr)
            ->first();

        if ($intervalMetrics->isEmpty() && ! $dailyMetric) {
            return null;
        }

        $totalTalk = (int) $intervalMetrics->sum('talk_seconds');
        $totalHold = (int) $intervalMetrics->sum('hold_seconds');
        $totalWrap = (int) $intervalMetrics->sum('wrap_seconds');
        $totalReady = (int) $intervalMetrics->sum('ready_seconds');
        $totalNotReady = (int) $intervalMetrics->sum('not_ready_seconds');
        $totalCalls = (int) $intervalMetrics->sum('calls_handled');
        $totalLogged = $totalTalk + $totalHold + $totalWrap + $totalReady + $totalNotReady;

        $avgOccupancy = $intervalMetrics->avg('occupancy') ?? 0;
        $avgUtilization = $intervalMetrics->avg('utilization') ?? 0;
        $avgAdherence = $intervalMetrics->avg('adherence') ?? 0;

        $productiveSeconds = $totalTalk + $totalHold + $totalWrap;
        $ahtSeconds = ServiceQualityMetrics::aht($totalTalk, $totalHold, $totalWrap, $totalCalls);

        $productivity = RealtimeMetrics::productivity($productiveSeconds, $totalLogged);

        $acwSeconds = $totalCalls > 0
            ? round($totalWrap / $totalCalls, 2)
            : 0;

        $scheduledMinutes = $dailyMetric?->login_seconds
            ? (int) round($dailyMetric->login_seconds / 60)
            : 0;

        $conformance = RealtimeMetrics::conformance($totalLogged / 60, $scheduledMinutes);

        $shrinkageMinutes = (int) HistoricalShrinkage::where('employee_id', $employeeId)
            ->whereDate('date', $dateStr)
            ->sum('duration_minutes');

        $shrinkagePct = CapacityMetrics::shrinkage($scheduledMinutes - $shrinkageMinutes, $scheduledMinutes);

        $qualityScore = Evaluation::where('employee_id', $employeeId)
            ->operational()
            ->whereDate('dteval', $dateStr)
            ->whereNotNull('score')
            ->avg('score');

        $forecastAccuracy = ForecastAccuracy::where('evaluation_date', $dateStr)
            ->avg('accuracy');

        $asaSeconds = $this->calculateAsa($employeeId, $dateStr);
        $serviceLevel = $this->calculateServiceLevel($employeeId, $dateStr);
        $fcrPct = $this->calculateFcr($employeeId, $dateStr);
        $transferRatePct = $this->calculateTransferRate();

        $loginSeconds = $dailyMetric?->login_seconds ?? $totalLogged;

        return DailyKpi::updateOrCreate(
            [
                'evaluation_date' => $dateStr,
                'granularity' => 'employee',
                'dim_employee_id' => $employeeId,
                'dim_team_id' => $teamId,
                'organizational_unit_id' => $organizationalUnitId,
                'dim_queue_id' => null,
            ],
            [
                'occupancy' => round($avgOccupancy, 2),
                'utilization' => round($avgUtilization, 2),
                'productivity' => $productivity,
                'conformance' => $conformance,
                'adherence' => round($avgAdherence, 2),
                'aht_seconds' => $ahtSeconds,
                'acw_seconds' => $acwSeconds,
                'asa_seconds' => $asaSeconds,
                'service_level' => $serviceLevel,
                'shrinkage_pct' => $shrinkagePct,
                'forecast_accuracy_pct' => $forecastAccuracy ? round((float) $forecastAccuracy, 2) : null,
                'quality_score' => $qualityScore ? round((float) $qualityScore, 2) : null,
                'fcr_pct' => $fcrPct,
                'transfer_rate_pct' => $transferRatePct,
                'total_calls' => $totalCalls,
                'total_talk_seconds' => $totalTalk,
                'total_hold_seconds' => $totalHold,
                'total_wrap_seconds' => $totalWrap,
                'total_ready_seconds' => $totalReady,
                'total_not_ready_seconds' => $totalNotReady,
                'total_login_seconds' => $loginSeconds,
                'total_scheduled_minutes' => $scheduledMinutes,
            ],
        );
    }

    /**
     * Tasas agregadas recalculadas desde componentes sumados (ADR-0034).
     *
     * - Tasas temporales (occupancy/utilization/productivity/conformance)
     *   y AHT/ACW se recomputan desde totales: equipos desiguales no sesgan.
     * - Métricas sin denominador propio (adherence/asa/service/fcr/shrinkage/
     *   quality) usan promedio ponderado por login o llamadas.
     * - Todo null ⇒ null (sin ceros artificiales).
     *
     * @return array{occupancy: ?float, utilization: ?float, productivity: ?float, conformance: ?float, adherence: ?float, aht_seconds: ?float, acw_seconds: ?float, asa_seconds: ?float, service_level: ?float, fcr_pct: ?float, shrinkage_pct: ?float, quality_score: ?float}
     */
    private function ratesFromTotals(Collection $kpis): array
    {
        $talk = (int) $kpis->sum('total_talk_seconds');
        $hold = (int) $kpis->sum('total_hold_seconds');
        $wrap = (int) $kpis->sum('total_wrap_seconds');
        $ready = (int) $kpis->sum('total_ready_seconds');
        $login = (int) $kpis->sum('total_login_seconds');
        $calls = (int) $kpis->sum('total_calls');
        $scheduled = (int) $kpis->sum('total_scheduled_minutes');
        $productive = $talk + $hold + $wrap;

        return [
            'occupancy' => $ready > 0 ? round($productive / $ready * 100, 2) : null,
            'utilization' => $login > 0 ? round($productive / $login * 100, 2) : null,
            'productivity' => $login > 0 ? round($productive / $login * 100, 2) : null,
            'conformance' => $scheduled > 0 ? round(($login / 60) / $scheduled * 100, 2) : null,
            'adherence' => $this->weightedAvg($kpis, 'adherence', 'total_login_seconds'),
            'aht_seconds' => $calls > 0 ? round(($talk + $hold + $wrap) / $calls, 2) : null,
            'acw_seconds' => $calls > 0 ? round($wrap / $calls, 2) : null,
            'asa_seconds' => $this->weightedAvg($kpis, 'asa_seconds', 'total_calls'),
            'service_level' => $this->weightedAvg($kpis, 'service_level', 'total_calls'),
            'fcr_pct' => $this->weightedAvg($kpis, 'fcr_pct', 'total_calls'),
            'shrinkage_pct' => $this->weightedAvg($kpis, 'shrinkage_pct', 'total_scheduled_minutes'),
            'quality_score' => $this->weightedAvg($kpis, 'quality_score', 'total_calls'),
        ];
    }

    private function weightedAvg(Collection $kpis, string $valueField, string $weightField): ?float
    {
        $weighted = 0.0;
        $weights = 0.0;

        foreach ($kpis as $kpi) {
            $value = $kpi->{$valueField};
            $weight = (float) ($kpi->{$weightField} ?? 0);

            if ($value === null || $weight <= 0) {
                continue;
            }

            $weighted += ((float) $value) * $weight;
            $weights += $weight;
        }

        return $weights > 0 ? round($weighted / $weights, 2) : null;
    }

    private function aggregateByTeam(Collection $employeeKpis, string $dateStr): array
    {
        $byTeam = $employeeKpis->groupBy('dim_team_id')->filter(fn ($items, $teamId) => $teamId !== null && $teamId !== '');
        $created = [];

        foreach ($byTeam as $teamId => $kpis) {
            $teamId = (int) $teamId;
            // ADR-0034: tasas recalculadas desde componentes, no promedios de promedios.
            $rates = $this->ratesFromTotals($kpis);

            DailyKpi::updateOrCreate(
                [
                    'evaluation_date' => $dateStr,
                    'granularity' => 'team',
                    'dim_employee_id' => null,
                    'dim_team_id' => $teamId,
                    'organizational_unit_id' => null,
                    'dim_queue_id' => null,
                ],
                [
                    'occupancy' => $rates['occupancy'],
                    'utilization' => $rates['utilization'],
                    'productivity' => $rates['productivity'],
                    'conformance' => $rates['conformance'],
                    'adherence' => $rates['adherence'],
                    'aht_seconds' => $rates['aht_seconds'],
                    'acw_seconds' => $rates['acw_seconds'],
                    'asa_seconds' => $rates['asa_seconds'],
                    'service_level' => $rates['service_level'],
                    'fcr_pct' => $rates['fcr_pct'],
                    'shrinkage_pct' => $rates['shrinkage_pct'],
                    'quality_score' => $rates['quality_score'],
                    'total_calls' => $kpis->sum('total_calls'),
                    'total_talk_seconds' => $kpis->sum('total_talk_seconds'),
                    'total_hold_seconds' => $kpis->sum('total_hold_seconds'),
                    'total_wrap_seconds' => $kpis->sum('total_wrap_seconds'),
                    'total_ready_seconds' => $kpis->sum('total_ready_seconds'),
                    'total_not_ready_seconds' => $kpis->sum('total_not_ready_seconds'),
                    'total_login_seconds' => $kpis->sum('total_login_seconds'),
                    'total_scheduled_minutes' => $kpis->sum('total_scheduled_minutes'),
                ],
            );

            $created[] = $teamId;
        }

        return $created;
    }

    private function aggregateByUnit(Collection $employeeKpis, string $dateStr): array
    {
        $byUnit = $employeeKpis->groupBy('organizational_unit_id')->filter(fn ($items, $unitId) => $unitId !== null && $unitId !== '');
        $created = [];

        foreach ($byUnit as $unitId => $kpis) {
            // ADR-0034: tasas recalculadas desde componentes, no promedios de promedios.
            $rates = $this->ratesFromTotals($kpis);

            DailyKpi::updateOrCreate(
                [
                    'evaluation_date' => $dateStr,
                    'granularity' => 'unit',
                    'dim_employee_id' => null,
                    'dim_team_id' => null,
                    'organizational_unit_id' => (int) $unitId,
                    'dim_queue_id' => null,
                ],
                [
                    'occupancy' => $rates['occupancy'],
                    'utilization' => $rates['utilization'],
                    'productivity' => $rates['productivity'],
                    'conformance' => $rates['conformance'],
                    'adherence' => $rates['adherence'],
                    'aht_seconds' => $rates['aht_seconds'],
                    'acw_seconds' => $rates['acw_seconds'],
                    'asa_seconds' => $rates['asa_seconds'],
                    'service_level' => $rates['service_level'],
                    'fcr_pct' => $rates['fcr_pct'],
                    'shrinkage_pct' => $rates['shrinkage_pct'],
                    'quality_score' => $rates['quality_score'],
                    'total_calls' => $kpis->sum('total_calls'),
                    'total_talk_seconds' => $kpis->sum('total_talk_seconds'),
                    'total_hold_seconds' => $kpis->sum('total_hold_seconds'),
                    'total_wrap_seconds' => $kpis->sum('total_wrap_seconds'),
                    'total_ready_seconds' => $kpis->sum('total_ready_seconds'),
                    'total_not_ready_seconds' => $kpis->sum('total_not_ready_seconds'),
                    'total_login_seconds' => $kpis->sum('total_login_seconds'),
                    'total_scheduled_minutes' => $kpis->sum('total_scheduled_minutes'),
                ],
            );

            $created[] = (int) $unitId;
        }

        return $created;
    }

    private function calculateGlobal(Collection $employeeKpis, string $dateStr): ?DailyKpi
    {
        if ($employeeKpis->isEmpty()) {
            return null;
        }

        // ADR-0034: tasas recalculadas desde componentes, no promedios de promedios.
        $rates = $this->ratesFromTotals($employeeKpis);

        $forecastAccuracy = ForecastAccuracy::where('evaluation_date', $dateStr)
            ->avg('accuracy');

        return DailyKpi::updateOrCreate(
            [
                'evaluation_date' => $dateStr,
                'granularity' => 'global',
                'dim_employee_id' => null,
                'dim_team_id' => null,
                'organizational_unit_id' => null,
                'dim_queue_id' => null,
            ],
            [
                'occupancy' => $rates['occupancy'],
                'utilization' => $rates['utilization'],
                'productivity' => $rates['productivity'],
                'conformance' => $rates['conformance'],
                'adherence' => $rates['adherence'],
                'aht_seconds' => $rates['aht_seconds'],
                'acw_seconds' => $rates['acw_seconds'],
                'asa_seconds' => $rates['asa_seconds'],
                'service_level' => $rates['service_level'],
                'fcr_pct' => $rates['fcr_pct'],
                'shrinkage_pct' => $rates['shrinkage_pct'],
                'quality_score' => $rates['quality_score'],
                'forecast_accuracy_pct' => $forecastAccuracy ? round((float) $forecastAccuracy, 2) : null,
                'total_calls' => $employeeKpis->sum('total_calls'),
                'total_talk_seconds' => $employeeKpis->sum('total_talk_seconds'),
                'total_hold_seconds' => $employeeKpis->sum('total_hold_seconds'),
                'total_wrap_seconds' => $employeeKpis->sum('total_wrap_seconds'),
                'total_ready_seconds' => $employeeKpis->sum('total_ready_seconds'),
                'total_not_ready_seconds' => $employeeKpis->sum('total_not_ready_seconds'),
                'total_login_seconds' => $employeeKpis->sum('total_login_seconds'),
                'total_scheduled_minutes' => $employeeKpis->sum('total_scheduled_minutes'),
            ],
        );
    }

    private function calculateAsa(int $employeeId, string $dateStr): ?float
    {
        $handled = CallRecord::where('employee_id', $employeeId)
            ->whereDate('ivr_started_at', $dateStr)
            ->where('contact_disposition', ContactDisposition::Handled->value)
            ->whereNotNull('queue_time');

        $avg = $handled->avg('queue_time');

        return $avg ? round((float) $avg, 2) : null;
    }

    private function calculateServiceLevel(int $employeeId, string $dateStr, int $thresholdSeconds = 20): ?float
    {
        $handled = CallRecord::where('employee_id', $employeeId)
            ->whereDate('ivr_started_at', $dateStr)
            ->where('contact_disposition', ContactDisposition::Handled->value)
            ->whereNotNull('queue_time');

        $total = (int) $handled->count();

        if ($total === 0) {
            return null;
        }

        $within = (int) (clone $handled)->where('queue_time', '<=', $thresholdSeconds)->count();

        return ServiceQualityMetrics::serviceLevel($within, $total);
    }

    private function calculateFcr(int $employeeId, string $dateStr, int $repeatDays = 7): ?float
    {
        $todayCalls = CallRecord::where('employee_id', $employeeId)
            ->whereDate('ivr_started_at', $dateStr)
            ->where('contact_disposition', ContactDisposition::Handled->value)
            ->whereNotNull('phone_number')
            ->get(['id', 'phone_number', 'case_subtype_id'])
            ->unique('phone_number');

        if ($todayCalls->isEmpty()) {
            return null;
        }

        $repeatCount = 0;
        $repeatStart = now()->subDays($repeatDays)->startOfDay();

        foreach ($todayCalls as $call) {
            $priorCount = CallRecord::where('phone_number', $call->phone_number)
                ->where('case_subtype_id', $call->case_subtype_id)
                ->where('id', '!=', $call->id)
                ->whereDate('ivr_started_at', '>=', $repeatStart->toDateString())
                ->whereDate('ivr_started_at', '<', $dateStr)
                ->where('contact_disposition', ContactDisposition::Handled->value)
                ->count();

            if ($priorCount > 0) {
                $repeatCount++;
            }
        }

        $total = $todayCalls->count();

        return ServiceQualityMetrics::fcr($repeatCount, $total);
    }

    private function calculateTransferRate(): ?float
    {
        return null;
    }
}
