<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Models\DailyOperatorReport;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Shared\Contracts\Operations\AdherenceCalculatorInterface;
use App\Shared\Contracts\Schedules\DashboardScheduleQueriesInterface;
use App\Shared\Contracts\Telemetry\TelemetryRealtimeRepositoryInterface;
use App\Shared\Support\Metrics\AgentStateMetrics;
use App\Shared\Support\Metrics\OperatorDayMetrics;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CalculateDailyOperatorReportAction
{
    public function __construct(
        private TelemetryRealtimeRepositoryInterface $realtimeRepo,
        private DashboardScheduleQueriesInterface $scheduleQueries,
        private AdherenceCalculatorInterface $adherenceCalculator,
    ) {}

    /**
     * Calcula y guarda el reporte diario para un empleado en una fecha.
     */
    public function execute(int $employeeId, string $date): DailyOperatorReport
    {
        $day = Carbon::parse($date)->startOfDay();
        $today = $day->toDateString();
        $dayOfWeek = $day->dayOfWeekIso;
        $employee = Employee::find($employeeId);

        if (! $employee) {
            throw new \RuntimeException("Employee {$employeeId} no encontrado.");
        }

        // 1. Schedule snapshot (solo asignaciones vigentes de la semana correspondiente)
        $assignment = WeeklyScheduleAssignment::with('schedule')
            ->where('employee_id', $employeeId)
            ->where('day_of_week', $dayOfWeek)
            ->whereHas('weeklySchedule', fn ($q) => $q
                ->where('week_start_date', '<=', $today)
                ->where('week_end_date', '>=', $today)
            )
            ->first();

        $scheduledStart = $assignment?->start_time;
        $scheduledEnd = $assignment?->end_time;

        // 2. Transitions for time breakdown
        $transitions = $this->realtimeRepo->getBatchStateTransitions([$employeeId], $today);
        $breakdown = AgentStateMetrics::breakdown($transitions, $day);

        // 3. Real entry (primera transición conectada del día, no el último cambio de estado)
        $realEntry = $this->resolveRealEntry($transitions);

        $entryDiffMinutes = null;
        if ($realEntry && $scheduledStart) {
            $scheduledEntry = Carbon::parse($scheduledStart)->setDateFrom($day);
            $entryDiffMinutes = (int) $scheduledEntry->diffInMinutes($realEntry, false);
        }

        // 4. Call stats (a nivel de llamada, no de estado)
        $callStats = $this->realtimeRepo
            ->getCallStatsByEmployeeForDate($today, [$employeeId])
            ->first();

        $totalCalls = (int) ($callStats->total ?? 0);
        $handledCalls = (int) ($callStats->handled ?? 0);
        $abandonedCalls = (int) ($callStats->abandoned ?? 0);
        $callTalkSeconds = (int) ($callStats->handled_talk_seconds ?? 0);
        $callHoldSeconds = (int) ($callStats->handled_hold_seconds ?? 0);
        $callWorkSeconds = (int) ($callStats->handled_work_seconds ?? 0);

        // 5. Exceptions
        $exceptionCount = $this->scheduleQueries->getExceptionCount([$employeeId], $today);

        // 6. KPI calculation (composición canónica compartida)
        $metrics = OperatorDayMetrics::calculate(
            $breakdown,
            $handledCalls,
            $callTalkSeconds,
            $callHoldSeconds,
            $callWorkSeconds,
        );

        $occupancyPct = $metrics['occupancy_pct'];
        $productivityPct = $metrics['productivity_pct'];
        $avgHandleTime = $metrics['aht_seconds'];

        // Adherencia solo es aplicable cuando existe una jornada programada.
        $adherencePct = null;
        if ($scheduledStart && $scheduledEnd) {
            $adherence = $this->adherenceCalculator->forEmployeeOnDate($employeeId, $day);

            if (($adherence['scheduled_seconds'] ?? 0) > 0) {
                $adherencePct = $adherence['percentage'];
            }
        }

        $isComplete = $day->lt(Carbon::today());

        return DB::transaction(fn (): DailyOperatorReport => DailyOperatorReport::updateOrCreate(
            ['employee_id' => $employeeId, 'report_date' => $today],
            [
                'scheduled_start' => $scheduledStart,
                'scheduled_end' => $scheduledEnd,
                'lunch_start' => $assignment?->lunch_start_time,
                'lunch_end' => $assignment?->lunch_end_time,
                'break_start' => $assignment?->break_start_time,
                'break_end' => $assignment?->break_end_time,
                'talk_seconds' => $breakdown->talkSeconds,
                'ready_seconds' => $breakdown->readySeconds,
                'acw_seconds' => $breakdown->acwSeconds,
                'reserved_seconds' => $breakdown->reservedSeconds,
                'not_ready_seconds' => $breakdown->notReadySeconds,
                'lunch_seconds' => $breakdown->lunchSeconds,
                'break_seconds' => $breakdown->breakSeconds,
                'offline_seconds' => $breakdown->offlineSeconds,
                'total_calls' => $totalCalls,
                'handled_calls' => $handledCalls,
                'abandoned_calls' => $abandonedCalls,
                'total_talk_seconds' => $callTalkSeconds,
                'total_hold_seconds' => $callHoldSeconds,
                'total_work_seconds' => $callWorkSeconds,
                'adherence_pct' => $adherencePct,
                'occupancy_pct' => $occupancyPct,
                'productivity_pct' => $productivityPct,
                'avg_handle_time' => $avgHandleTime,
                'exception_count' => $exceptionCount,
                'has_exceptions' => $exceptionCount > 0,
                'real_entry' => $realEntry,
                'entry_diff_minutes' => $entryDiffMinutes,
                'is_complete' => $isComplete,
            ]
        ));
    }

    /**
     * Calcula reportes para todos los empleados activos en una fecha.
     *
     * @return array{success: int, error: int}
     */
    public function executeAll(string $date): array
    {
        $results = ['success' => 0, 'error' => 0];

        Employee::query()
            ->where('is_active', true)
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->select('id')
            ->chunkById(200, function ($employees) use ($date, &$results): void {
                foreach ($employees as $employee) {
                    try {
                        $this->execute((int) $employee->id, $date);
                        $results['success']++;
                    } catch (\Throwable $e) {
                        $results['error']++;
                        Log::error("Error calculando reporte diario para empleado {$employee->id} ({$date}): {$e->getMessage()}");
                    }
                }
            });

        return $results;
    }

    /**
     * Primera transición conectada del día. Un primer registro LOGOUT no es una entrada.
     *
     * @param  Collection<int, mixed>  $transitions
     */
    private function resolveRealEntry(Collection $transitions): ?CarbonInterface
    {
        $firstConnected = $transitions
            ->filter(fn ($transition): bool => $transition->transition_time !== null
                && AgentStateMetrics::isConnectedState($transition->agent_state))
            ->sortBy('transition_time')
            ->first();

        return $firstConnected !== null
            ? Carbon::parse($firstConnected->transition_time)
            : null;
    }
}
