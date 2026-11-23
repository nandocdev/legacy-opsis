<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Actions;

use App\Modules\OperationsModule\DTOs\DailyOperatorSnapshotDTO;
use App\Modules\OperationsModule\DTOs\DailyReportSummaryDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\WfmModule\Models\DailyOperatorReport;
use App\Shared\Contracts\Schedules\DashboardScheduleQueriesInterface;
use App\Shared\Contracts\Telemetry\TelemetryRealtimeRepositoryInterface;
use App\Shared\Support\Metrics\AgentStateMetrics;
use App\Shared\Support\Metrics\OperatorDayMetrics;
use App\Shared\Support\Metrics\RealtimeMetrics;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Construye el resumen diario por operador y los agregados de supervisión
 * para `/operations/reporte-diario`.
 *
 * Todas las consultas se ejecutan en lote para evitar N+1, incluso cuando se
 * renderiza un equipo completo. Las fórmulas de ocupación, productividad y AHT
 * son las canónicas del sistema (`RealtimeMetrics`, `ServiceQualityMetrics`);
 * no se redefine ninguna regla de negocio.
 */
final class BuildDailyReportAction
{
    public function __construct(
        private readonly TelemetryRealtimeRepositoryInterface $realtimeRepo,
        private readonly DashboardScheduleQueriesInterface $scheduleQueries,
    ) {}

    /**
     * @param  Collection<int, Employee>  $employees
     * @return array<int, DailyOperatorSnapshotDTO>
     */
    public function execute(Collection $employees, CarbonInterface $date): array
    {
        $employeeIds = $employees->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if (empty($employeeIds)) {
            return [];
        }

        $employees->loadMissing('team', 'position');

        $day = Carbon::parse($date->toDateString())->startOfDay();
        $today = $day->toDateString();
        $isToday = $day->isToday();

        $settings = $this->scheduleQueries->getOperationalSettings();
        $lateGraceSeconds = max(0, (int) ($settings['late_login_grace_period'] ?? 300));

        $assignments = $this->scheduleQueries
            ->getScheduledAssignmentsWithSchedule($employeeIds, $today, $day->dayOfWeekIso)
            ->keyBy('employee_id');

        $realtimeStates = $this->realtimeRepo
            ->getRealtimeStates($employeeIds)
            ->keyBy('employee_id');

        $transitions = $this->realtimeRepo
            ->getBatchStateTransitions($employeeIds, $today)
            ->groupBy('employee_id');

        $callStats = $this->realtimeRepo
            ->getCallStatsByEmployeeForDate($today, $employeeIds)
            ->keyBy('employee_id');

        $queuePerformance = $this->realtimeRepo
            ->getQueuePerformanceByEmployeeForDate($today, $employeeIds)
            ->groupBy('employee_id');

        $intradayActivities = $this->scheduleQueries
            ->getOverlappingIntradayActivities($employeeIds, $day->copy()->startOfDay(), $day->copy()->endOfDay())
            ->groupBy('employee_id');

        $exceptions = $this->scheduleQueries
            ->getExceptionsForRange($employeeIds, $day->copy()->startOfDay(), $day->copy()->endOfDay())
            ->groupBy('employee_id');

        $persistedReports = DailyOperatorReport::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('report_date', $today)
            ->get(['employee_id', 'adherence_pct', 'is_complete'])
            ->keyBy('employee_id');

        $snapshots = [];
        $teamNames = $this->resolveTeamNames($employeeIds, $today);

        foreach ($employees as $employee) {
            $employeeTransitions = $transitions->get($employee->id, collect());
            $state = $realtimeStates->get($employee->id);
            $assignment = $assignments->get($employee->id);
            $breakdown = AgentStateMetrics::breakdown($employeeTransitions, $day);
            $stats = $callStats->get($employee->id);

            $scheduledStart = $assignment?->start_time;
            $scheduledEnd = $assignment?->end_time;
            $hasSchedule = $assignment !== null && $scheduledStart !== null;
            $realEntry = $this->resolveRealEntry($employeeTransitions, $state, $day);

            $entryDiffSeconds = null;
            if ($realEntry !== null && $scheduledStart !== null) {
                $scheduledEntry = Carbon::parse($scheduledStart)->setDateFrom($day);
                $entryDiffSeconds = $realEntry->getTimestamp() - $scheduledEntry->getTimestamp();
            }

            $isLate = $entryDiffSeconds !== null && $entryDiffSeconds > $lateGraceSeconds;
            $lateMinutes = $isLate ? intdiv((int) $entryDiffSeconds, 60) : 0;

            $callsOffered = (int) ($stats->total ?? 0);
            $callsHandled = (int) ($stats->handled ?? 0);
            $callTalkSeconds = (int) ($stats->handled_talk_seconds ?? 0);
            $callHoldSeconds = (int) ($stats->handled_hold_seconds ?? 0);
            $callWorkSeconds = (int) ($stats->handled_work_seconds ?? 0);

            $connectedSeconds = $breakdown->connectedSeconds();
            $metrics = OperatorDayMetrics::calculate(
                $breakdown,
                $callsHandled,
                $callTalkSeconds,
                $callHoldSeconds,
                $callWorkSeconds,
            );

            $handlingSeconds = $metrics['handling_seconds'];
            $occupancyPct = $metrics['occupancy_pct'];
            $productivityPct = $metrics['productivity_pct'];
            $ahtSeconds = $metrics['aht_seconds'];

            $hasActivity = $connectedSeconds > 0 || $callsOffered > 0 || $callsHandled > 0;
            $hasTelemetry = $breakdown->totalSeconds() > 0;
            $dataIncomplete = $hasSchedule && (! $hasActivity || ! $hasTelemetry);

            $employeeExceptions = $exceptions->get($employee->id, collect())
                ->map(fn ($exception): array => [
                    'reason' => $exception->reason?->name ?? 'Excepción de horario',
                    'is_full_day' => (bool) $exception->is_full_day,
                    'start' => $exception->start_at?->format('H:i'),
                    'end' => $exception->end_at?->format('H:i'),
                ])
                ->values()
                ->all();

            $persisted = $persistedReports->get($employee->id);

            $snapshots[$employee->id] = new DailyOperatorSnapshotDTO(
                employeeId: (int) $employee->id,
                fullName: $employee->full_name,
                teamName: $teamNames[(int) $employee->id] ?? $employee->team?->name,
                positionName: $employee->position?->name,
                username: $employee->username,
                scheduledEntry: $scheduledStart?->format('H:i') ?? '--:--',
                scheduledEnd: $scheduledEnd?->format('H:i'),
                realtimeEntry: $realEntry?->format('H:i'),
                scheduledLunch: $this->formatRange($assignment?->lunch_start_time, $assignment?->lunch_end_time),
                lunchDurationMinutes: (int) ($assignment?->schedule?->lunch_minutes ?? 0),
                scheduledBreak: $this->formatRange($assignment?->break_start_time, $assignment?->break_end_time),
                breakDurationMinutes: (int) ($assignment?->schedule?->break_minutes ?? 0),
                realtimeLunchSeconds: $breakdown->lunchSeconds,
                realtimeBreakSeconds: $breakdown->breakSeconds,
                currentState: (string) ($state?->current_state ?? 'OFFLINE'),
                reasonCode: $state?->reason_code,
                isToday: $isToday,
                isConnected: $connectedSeconds > 0
                    || ($isToday && $state !== null && AgentStateMetrics::isConnectedState($state->current_state)),
                hasSchedule: $hasSchedule,
                hasActivity: $hasActivity,
                hasTelemetry: $hasTelemetry,
                dataIncomplete: $dataIncomplete,
                loggedInSeconds: $connectedSeconds,
                talkSeconds: $breakdown->talkSeconds,
                readySeconds: $breakdown->readySeconds,
                notReadySeconds: $breakdown->notReadySeconds,
                workSeconds: $breakdown->acwSeconds,
                callsOffered: $callsOffered,
                callsHandled: $callsHandled,
                callsAbandoned: (int) ($stats->abandoned ?? 0),
                handlingSeconds: $handlingSeconds,
                ahtSeconds: $ahtSeconds,
                occupancyPct: $occupancyPct,
                productivityPct: $productivityPct,
                adherencePct: $persisted?->adherence_pct,
                entryDiffMinutes: $entryDiffSeconds !== null ? (int) round($entryDiffSeconds / 60) : null,
                lateMinutes: $lateMinutes,
                isLate: $isLate,
                stateBreakdown: $breakdown,
                queuePerformance: $this->mapQueuePerformance(
                    $queuePerformance->get($employee->id, collect())
                ),
                intradayEvents: $this->mapIntradayEvents($intradayActivities->get($employee->id, collect())),
                exceptions: $employeeExceptions,
            );
        }

        return $snapshots;
    }

    /**
     * Agrega los snapshots para los KPI, gráficos y secciones de supervisión.
     *
     * @param  array<int, DailyOperatorSnapshotDTO>  $snapshots
     */
    public function summarize(array $snapshots, CarbonInterface $date): DailyReportSummaryDTO
    {
        $list = array_values($snapshots);
        $employeeIds = array_map(fn (DailyOperatorSnapshotDTO $snapshot): int => $snapshot->employeeId, $list);

        $connectedSeconds = 0;
        $auxSeconds = 0;
        $productiveSeconds = 0;
        $totalTalk = 0;
        $totalHold = 0;
        $totalAcw = 0;
        $totalReady = 0;
        $totalNotReady = 0;
        $totalLunch = 0;
        $totalBreak = 0;
        $totalOffline = 0;
        $totalOther = 0;
        $totalHandling = 0;
        $callsOffered = 0;
        $callsHandled = 0;
        $callsAbandoned = 0;
        $operatorsScheduled = 0;
        $operatorsConnected = 0;

        $lateRows = [];
        $exceptionRows = [];
        $incompleteRows = [];
        $incidentEmployeeIds = [];

        $queueTotals = [];
        $teamTotals = [];

        foreach ($list as $snapshot) {
            $connectedSeconds += $snapshot->loggedInSeconds;
            $auxSeconds += $snapshot->stateBreakdown->auxiliarySeconds();
            $productiveSeconds += $snapshot->stateBreakdown->productiveSeconds();
            $totalTalk += $snapshot->stateBreakdown->talkSeconds;
            $totalHold += $snapshot->stateBreakdown->holdSeconds;
            $totalAcw += $snapshot->stateBreakdown->acwSeconds;
            $totalReady += $snapshot->stateBreakdown->readySeconds;
            $totalNotReady += $snapshot->stateBreakdown->notReadySeconds;
            $totalLunch += $snapshot->stateBreakdown->lunchSeconds;
            $totalBreak += $snapshot->stateBreakdown->breakSeconds;
            $totalOffline += $snapshot->stateBreakdown->offlineSeconds;
            $totalOther += $snapshot->stateBreakdown->otherSeconds;
            $totalHandling += $snapshot->handlingSeconds;
            $callsOffered += $snapshot->callsOffered;
            $callsHandled += $snapshot->callsHandled;
            $callsAbandoned += $snapshot->callsAbandoned;
            $operatorsScheduled += $snapshot->hasSchedule ? 1 : 0;
            $operatorsConnected += $snapshot->isConnected ? 1 : 0;

            if ($snapshot->isLate) {
                $lateRows[] = [
                    'employee_id' => $snapshot->employeeId,
                    'name' => $snapshot->fullName,
                    'username' => $snapshot->username,
                    'team' => $snapshot->teamName,
                    'detail' => $snapshot->lateMinutes > 0
                        ? 'Entrada '.$snapshot->realtimeEntry.' · +'.$snapshot->lateMinutes.' min'
                        : 'Entrada '.$snapshot->realtimeEntry.' · menos de 1 min',
                    'minutes' => $snapshot->lateMinutes,
                ];
                $incidentEmployeeIds[$snapshot->employeeId] = true;
            }

            foreach ($snapshot->exceptions as $exception) {
                $exceptionRows[] = [
                    'employee_id' => $snapshot->employeeId,
                    'name' => $snapshot->fullName,
                    'username' => $snapshot->username,
                    'team' => $snapshot->teamName,
                    'detail' => $exception['reason']
                        .($exception['is_full_day']
                            ? ' · jornada completa'
                            : ' · '.($exception['start'] ?? '--:--').'–'.($exception['end'] ?? '--:--')),
                ];
                $incidentEmployeeIds[$snapshot->employeeId] = true;
            }

            if ($snapshot->dataIncomplete) {
                $incompleteRows[] = [
                    'employee_id' => $snapshot->employeeId,
                    'name' => $snapshot->fullName,
                    'username' => $snapshot->username,
                    'team' => $snapshot->teamName,
                    'detail' => ! $snapshot->hasActivity
                        ? 'Sin actividad ni llamadas registradas'
                        : (! $snapshot->hasTelemetry
                            ? 'Llamadas sin telemetría de estados'
                            : 'Sin marcaje de entrada'),
                ];
                $incidentEmployeeIds[$snapshot->employeeId] = true;
            }

            foreach ($snapshot->queuePerformance as $queue) {
                $name = (string) ($queue['queue_name'] ?? '—');
                $queueTotals[$name] ??= [
                    'queue_name' => $name,
                    'offered' => 0,
                    'handled' => 0,
                    'abandoned' => 0,
                    'aht_weighted' => 0.0,
                    'aht_handled' => 0,
                    'aht_goal' => null,
                ];
                $queueTotals[$name]['offered'] += (int) ($queue['total_offered'] ?? 0);
                $queueTotals[$name]['handled'] += (int) ($queue['handled'] ?? 0);
                $queueTotals[$name]['abandoned'] += (int) ($queue['abandoned'] ?? 0);
                $queueTotals[$name]['aht_goal'] ??= $queue['aht_goal'] ?? null;

                if (($queue['avg_aht'] ?? null) !== null && (int) ($queue['handled'] ?? 0) > 0) {
                    $queueTotals[$name]['aht_weighted'] += (float) $queue['avg_aht'] * (int) $queue['handled'];
                    $queueTotals[$name]['aht_handled'] += (int) $queue['handled'];
                }
            }

            $teamName = $snapshot->teamName ?: 'Sin equipo';
            $teamTotals[$teamName] ??= [
                'team_name' => $teamName,
                'operators' => 0,
                'scheduled' => 0,
                'connected' => 0,
                'calls_handled' => 0,
                'connected_seconds' => 0,
                'aux_seconds' => 0,
                'productive_seconds' => 0,
                'incidents' => 0,
                'talk_seconds' => 0,
                'hold_seconds' => 0,
                'acw_seconds' => 0,
                'handling_seconds' => 0,
                'handled_calls' => 0,
            ];
            $teamTotals[$teamName]['operators']++;
            $teamTotals[$teamName]['scheduled'] += $snapshot->hasSchedule ? 1 : 0;
            $teamTotals[$teamName]['connected'] += $snapshot->isConnected ? 1 : 0;
            $teamTotals[$teamName]['calls_handled'] += $snapshot->callsHandled;
            $teamTotals[$teamName]['connected_seconds'] += $snapshot->loggedInSeconds;
            $teamTotals[$teamName]['aux_seconds'] += $snapshot->stateBreakdown->auxiliarySeconds();
            $teamTotals[$teamName]['productive_seconds'] += $snapshot->stateBreakdown->productiveSeconds();
            $teamTotals[$teamName]['talk_seconds'] += $snapshot->stateBreakdown->talkSeconds;
            $teamTotals[$teamName]['hold_seconds'] += $snapshot->stateBreakdown->holdSeconds;
            $teamTotals[$teamName]['acw_seconds'] += $snapshot->stateBreakdown->acwSeconds;
            $teamTotals[$teamName]['handling_seconds'] += $snapshot->handlingSeconds;
            $teamTotals[$teamName]['handled_calls'] += $snapshot->callsHandled;
            $teamTotals[$teamName]['incidents'] += $snapshot->hasIncident() ? 1 : 0;
        }

        usort($lateRows, fn (array $a, array $b): int => ($b['minutes'] ?? 0) <=> ($a['minutes'] ?? 0));

        $queueRows = array_values($queueTotals);
        foreach ($queueRows as &$queueRow) {
            $queueRow['avg_aht'] = $queueRow['aht_handled'] > 0
                ? round($queueRow['aht_weighted'] / $queueRow['aht_handled'], 1)
                : null;
            $queueRow['meets_goal'] = $queueRow['avg_aht'] !== null && $queueRow['aht_goal'] !== null
                ? $queueRow['avg_aht'] <= (float) $queueRow['aht_goal']
                : null;
            $queueRow['handled_ratio_pct'] = $queueRow['offered'] > 0
                ? round(min(100.0, ($queueRow['handled'] / $queueRow['offered']) * 100), 1)
                : 0.0;
            unset($queueRow['aht_weighted'], $queueRow['aht_handled']);
        }
        unset($queueRow);
        usort($queueRows, fn (array $a, array $b): int => $b['handled'] <=> $a['handled']);

        $teamRows = array_values($teamTotals);
        foreach ($teamRows as &$teamRow) {
            $teamRow['occupancy_pct'] = RealtimeMetrics::occupancy(
                $teamRow['talk_seconds'],
                $teamRow['hold_seconds'],
                $teamRow['acw_seconds'],
                $teamRow['connected_seconds'],
                $teamRow['aux_seconds'],
            );
            $teamRow['productivity_pct'] = RealtimeMetrics::productivity(
                $teamRow['productive_seconds'],
                $teamRow['connected_seconds'],
            );
            $teamRow['aht_seconds'] = $teamRow['handled_calls'] > 0
                ? round($teamRow['handling_seconds'] / $teamRow['handled_calls'], 1)
                : null;
        }
        unset($teamRow);
        usort($teamRows, fn (array $a, array $b): int => $b['calls_handled'] <=> $a['calls_handled']);

        $stateDistribution = array_values(array_filter([
            ['label' => 'Productivo', 'minutes' => (int) round(($totalTalk + $totalHold + $totalAcw) / 60)],
            ['label' => 'Disponible', 'minutes' => (int) round($totalReady / 60)],
            ['label' => 'Auxiliar', 'minutes' => (int) round(($totalNotReady + $totalLunch + $totalBreak) / 60)],
            ['label' => 'Desconectado', 'minutes' => (int) round($totalOffline / 60)],
            ['label' => 'Otro', 'minutes' => (int) round($totalOther / 60)],
        ], fn (array $row): bool => $row['minutes'] > 0));

        return new DailyReportSummaryDTO(
            operatorsTotal: count($list),
            operatorsScheduled: $operatorsScheduled,
            operatorsConnected: $operatorsConnected,
            callsOffered: $callsOffered,
            callsHandled: $callsHandled,
            callsAbandoned: $callsAbandoned,
            ahtSeconds: $callsHandled > 0 ? round($totalHandling / $callsHandled, 1) : null,
            occupancyPct: RealtimeMetrics::occupancy($totalTalk, $totalHold, $totalAcw, $connectedSeconds, $auxSeconds),
            productivityPct: RealtimeMetrics::productivity($productiveSeconds, $connectedSeconds),
            incidentsCount: count($incidentEmployeeIds),
            lateCount: count($lateRows),
            exceptionCount: count($exceptionRows),
            incompleteCount: count($incompleteRows),
            connectedSeconds: $connectedSeconds,
            auxSeconds: $auxSeconds,
            productiveSeconds: $productiveSeconds,
            stateDistribution: $stateDistribution,
            hourlyCalls: $this->buildHourlyCalls(
                empty($employeeIds) ? collect() : $this->realtimeRepo->getHourlyCallVolumeForDate($date->toDateString(), $employeeIds)
            ),
            queueRows: $queueRows,
            teamRows: $teamRows,
            lateRows: $lateRows,
            exceptionRows: $exceptionRows,
            incompleteRows: $incompleteRows,
            lastTelemetryUpdate: $this->realtimeRepo->getLatestUpdate(),
        );
    }

    /**
     * @param  Collection<int, object>  $hourly
     * @return array{categories: array<int, string>, offered: array<int, int>, handled: array<int, int>, has_data: bool, peak_label: ?string, peak_value: int}
     */
    private function buildHourlyCalls(Collection $hourly): array
    {
        $byHour = $hourly->keyBy('hour_of_day');
        $hours = range(6, 18);

        if ($byHour->isNotEmpty()) {
            $min = min(6, (int) $byHour->keys()->min());
            $max = max(18, (int) $byHour->keys()->max());
            $hours = range($min, $max);
        }

        $categories = [];
        $offered = [];
        $handled = [];
        $peakHour = null;
        $peakValue = 0;

        foreach ($hours as $hour) {
            $row = $byHour->get($hour);
            $offeredValue = (int) ($row->offered ?? 0);
            $handledValue = (int) ($row->handled ?? 0);

            $categories[] = str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00';
            $offered[] = $offeredValue;
            $handled[] = $handledValue;

            if ($offeredValue > $peakValue) {
                $peakValue = $offeredValue;
                $peakHour = $hour;
            }
        }

        return [
            'categories' => $categories,
            'offered' => $offered,
            'handled' => $handled,
            'has_data' => $peakValue > 0,
            'peak_label' => $peakHour !== null
                ? str_pad((string) $peakHour, 2, '0', STR_PAD_LEFT).':00'
                : null,
            'peak_value' => $peakValue,
        ];
    }

    /**
     * Resuelve el equipo que el empleado tenía en la fecha del reporte.
     *
     * `employees.team_id` es un caché del equipo actual; para fechas históricas
     * se usa la membresía vigente en `team_members` y se cae al caché solo si no
     * existe historial.
     *
     * @param  int[]  $employeeIds
     * @return array<int, string>
     */
    private function resolveTeamNames(array $employeeIds, string $date): array
    {
        return TeamMember::query()
            ->join('teams', 'teams.id', '=', 'team_members.team_id')
            ->whereIn('team_members.employee_id', $employeeIds)
            ->whereDate('team_members.joined_at', '<=', $date)
            ->where(fn ($query) => $query
                ->whereNull('team_members.left_at')
                ->orWhereDate('team_members.left_at', '>=', $date))
            ->orderByDesc('team_members.joined_at')
            ->orderByDesc('team_members.id')
            ->select('team_members.employee_id', 'teams.name')
            ->get()
            ->unique('employee_id')
            ->mapWithKeys(fn ($row): array => [(int) $row->employee_id => $row->name])
            ->all();
    }

    /**
     * @param  Collection<int, object>  $queues
     * @return array<int, array<string, mixed>>
     */
    private function mapQueuePerformance(Collection $queues): array
    {
        return $queues
            ->map(fn (object $queue): array => [
                'queue_name' => $queue->queue_name,
                'total_offered' => (int) ($queue->total_offered ?? 0),
                'handled' => (int) ($queue->handled ?? 0),
                'abandoned' => (int) ($queue->abandoned ?? 0),
                'avg_aht' => $queue->avg_aht !== null ? (float) $queue->avg_aht : null,
                'aht_goal' => $queue->aht_goal ?? null,
            ])
            ->values()
            ->all();
    }

    /**
     * Primera transición conectada del día. No se usa `last_changed_at` del estado
     * en tiempo real porque ese valor representa el último cambio de estado, no la entrada.
     *
     * @param  Collection<int, mixed>  $transitions
     */
    private function resolveRealEntry(
        Collection $transitions,
        ?object $realtimeState,
        CarbonInterface $date,
    ): ?CarbonInterface {
        $firstConnected = $transitions
            ->filter(fn ($transition): bool => $transition->transition_time !== null
                && AgentStateMetrics::isConnectedState($transition->agent_state))
            ->sortBy('transition_time')
            ->first();

        if ($firstConnected !== null) {
            return Carbon::parse($firstConnected->transition_time);
        }

        if (! $date->isToday() || $realtimeState === null || $realtimeState->last_changed_at === null) {
            return null;
        }

        if (! AgentStateMetrics::isConnectedState($realtimeState->current_state)) {
            return null;
        }

        $lastChangedAt = Carbon::parse($realtimeState->last_changed_at);

        return $lastChangedAt->isSameDay($date) ? $lastChangedAt : null;
    }

    private function formatRange(mixed $start, mixed $end): ?string
    {
        if ($start === null || $end === null) {
            return null;
        }

        return Carbon::parse($start)->format('H:i').' - '.Carbon::parse($end)->format('H:i');
    }

    /**
     * @param  Collection<int, mixed>  $activities
     * @return array<int, array<string, string>>
     */
    private function mapIntradayEvents(Collection $activities): array
    {
        return $activities
            ->sortBy(fn ($activity) => $activity->getRangeStart()?->getTimestamp() ?? PHP_INT_MAX)
            ->map(fn ($activity): array => [
                'time' => $activity->getRangeStart()?->format('H:i') ?? '--:--',
                'title' => $activity->activityType?->name ?? 'Actividad',
                'detail' => trim(($activity->employee?->team?->name ?? '').
                    ($activity->employee ? ' · '.$activity->employee->full_name : '')),
            ])
            ->values()
            ->all();
    }
}
