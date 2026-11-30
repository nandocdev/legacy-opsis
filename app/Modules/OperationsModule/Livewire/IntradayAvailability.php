<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire;

use App\Modules\OperationsModule\Actions\CalculateRealAdherenceAction;
use App\Modules\OperationsModule\Services\OperationsOrganizationalScopeService;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Shared\Contracts\Schedules\DashboardScheduleQueriesInterface;
use App\Shared\Contracts\Telemetry\TelemetryRealtimeRepositoryInterface;
use App\Shared\Contracts\Telemetry\TelemetryServiceInterface;
use App\Shared\Contracts\WfmModule\ExpectedAgentStateInterface;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Componente interactivo para el Dashboard de Disponibilidad Intradía.
 * Muestra el estado actual de los agentes comparado con su horario planificado.
 */
class IntradayAvailability extends Component
{
    public int $refreshInterval = 10;

    public ?int $teamId = null;

    public ?string $estadoFilter = null;

    #[Computed]
    public function realtimeMetrics(): array
    {
        $realtimeRepo = app(TelemetryRealtimeRepositoryInterface::class);
        $scheduleQueries = app(DashboardScheduleQueriesInterface::class);
        $telemetryService = app(TelemetryServiceInterface::class);
        $expectedAction = app(ExpectedAgentStateInterface::class);

        $user = auth()->user();
        $scopeService = app(OperationsOrganizationalScopeService::class);
        $visibleIds = $user
            ? $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id)
            : [];

        $operadorIds = Employee::whereIn('position_id', [1, 2, 5, 11, 13])
            ->when($visibleIds !== null, fn ($q) => $q->whereIn('id', $visibleIds === [] ? [0] : $visibleIds))
            ->when($this->teamId, fn ($q) => $q->whereHas('currentTeamMember', fn ($mq) => $mq->where('team_id', $this->teamId)->where('is_active', true)))
            ->pluck('id')
            ->toArray();

        $empty = [
            'total_scheduled' => 0,
            'total_connected' => 0,
            'adherence' => 0,
            'talking' => 0,
            'ready' => 0,
            'not_ready' => 0,
            'not_ready_breakdown' => [],
            'raw_states' => collect(),
            'buckets' => [],
            'bucket_counts' => ['efectivos' => 0, 'ocupados' => 0, 'en_pausa' => 0, 'ausentes' => 0, 'desconectados' => 0, 'excepcionados' => 0, 'sin_info' => 0],
            'by_team' => [],
            'team_options' => [],
            'agents' => [],
            'agents_total' => 0,
            'agents_truncated' => false,
            'states_dist' => [],
            'capacity_planned' => 0,
            'capacity_effective' => 0,
        ];

        if (empty($operadorIds)) {
            return $empty;
        }

        $employees = Employee::whereIn('id', $operadorIds)->with('team:id,name')->get()->keyBy('id');

        $teamIds = $user
            ? $scopeService->resolveOperationalTeamIds((int) $user->id, $user->employee?->id)
            : [];
        $teamOptions = empty($teamIds)
            ? collect()
            : Team::whereIn('id', $teamIds)->orderBy('name')->get(['id', 'name']);

        $allStates = $realtimeRepo->getRealtimeStates($operadorIds);
        $statesByEmployee = $allStates->keyBy('employee_id');

        $realtimeStates = (clone $allStates)->where('current_state', '!=', 'LOGOUT');

        $now = now();
        $today = $now->toDateString();
        $time = $now->toTimeString();

        $currentAssignments = $scheduleQueries->getScheduledForTime($operadorIds, $today, $now->dayOfWeekIso, $time);

        $scheduledEmployeeIds = $currentAssignments->pluck('employee_id')->unique()->values()->all();
        $connectedEmployeeIds = $realtimeStates->pluck('employee_id')->unique()->values()->all();

        $activeExceptions = $scheduleQueries->getActiveExceptionIds($operadorIds, $now);
        $exceptionSet = array_flip($activeExceptions);

        $totalScheduled = count($scheduledEmployeeIds);
        $totalConnected = count($connectedEmployeeIds);

        $absentIds = array_diff($scheduledEmployeeIds, $connectedEmployeeIds, $activeExceptions);
        $totalAbsent = count($absentIds);

        $totalExceptions = count(array_intersect($scheduledEmployeeIds, $activeExceptions));

        $talking = $realtimeStates->where('current_state', 'TALKING')->count();
        $ready = $realtimeStates->where('current_state', 'READY')->count();
        $notReady = $realtimeStates->where('current_state', 'NOT_READY')->count();

        $adherenceRes = app(CalculateRealAdherenceAction::class)->executeBatch($operadorIds, $now);
        $adherence = $adherenceRes['percentage'];

        $notReadyBreakdown = $realtimeStates->where('current_state', 'NOT_READY')
            ->groupBy('reason_code')
            ->map(fn ($group) => $group->count())
            ->toArray();

        // Clasificación explícita y disjunta de cada programado.
        // Efectivo = programado ∩ conectado ∩ READY (criterio provisional, ver nota en vista).
        $buckets = [];
        foreach ($scheduledEmployeeIds as $empId) {
            $state = $statesByEmployee->get($empId);
            $current = $state ? strtoupper($state->current_state ?? '') : null;

            if (isset($exceptionSet[$empId])) {
                $bucket = 'excepcionados';
            } elseif ($current === null || $current === '') {
                $bucket = 'sin_info';
            } elseif ($current === 'READY') {
                $bucket = 'efectivos';
            } elseif (in_array($current, ['TALKING', 'WORK', 'RESERVED'], true)) {
                $bucket = 'ocupados';
            } elseif ($current === 'NOT_READY') {
                $bucket = 'en_pausa';
            } elseif (in_array($current, ['LOGOUT', 'OFFLINE', 'LOGGED_OUT', 'UNKNOWN'], true)) {
                $bucket = 'desconectados';
            } else {
                $bucket = 'sin_info';
            }

            $buckets[$empId] = $bucket;
        }

        $bucketCounts = array_merge($empty['bucket_counts'], array_count_values($buckets));

        $byTeam = [];
        foreach ($employees->groupBy(fn ($e) => $e->team?->name ?? 'Sin equipo') as $teamName => $members) {
            $schedInTeam = array_intersect($members->keys()->all(), $scheduledEmployeeIds);
            $effInTeam = 0;
            foreach ($schedInTeam as $empId) {
                if (($buckets[$empId] ?? null) === 'efectivos') {
                    $effInTeam++;
                }
            }
            $byTeam[] = ['team' => $teamName, 'scheduled' => count($schedInTeam), 'effective' => $effInTeam];
        }
        usort($byTeam, fn ($a, $b) => $b['scheduled'] <=> $a['scheduled']);

        $expectedByEmployee = $expectedAction->executeBatch($operadorIds);
        $batchStates = $telemetryService->getBatchCurrentStates($scheduledEmployeeIds);

        $agents = [];
        foreach ($scheduledEmployeeIds as $empId) {
            $emp = $employees->get($empId);
            $real = $batchStates[$empId] ?? $statesByEmployee->get($empId);
            $expected = $expectedByEmployee[$empId] ?? ['type' => 'OFF', 'label' => 'Fuera de Jornada'];
            $lastChange = $real?->last_changed_at ?? null;
            $duration = 0;
            if ($lastChange) {
                try {
                    $duration = max(0, now()->timestamp - Carbon::parse($lastChange)->timestamp);
                } catch (\Throwable $th) {
                }
            }
            $agents[] = [
                'id' => $empId,
                'name' => $emp?->full_name ?? ('#'.$empId),
                'team' => $emp?->team?->name ?? '—',
                'scheduled' => true,
                'state' => $real ? strtoupper($real->current_state ?? 'OFFLINE') : 'SIN_DATO',
                'reason' => $real?->reason_code,
                'queue' => $real->metadata['queue_name'] ?? ($real->metadata['csq_name'] ?? null),
                'expected_label' => $expected['label'] ?? '—',
                'duration' => $duration,
                'bucket' => $buckets[$empId] ?? 'sin_info',
            ];
        }

        usort($agents, fn ($a, $b) => strcmp($a['name'], $b['name']));

        if ($this->estadoFilter) {
            $agents = array_values(array_filter($agents, fn ($a) => $a['bucket'] === $this->estadoFilter));
        }

        $agentsTotal = count($agents);
        $agentsTruncated = $agentsTotal > 150;
        if ($agentsTruncated) {
            $agents = array_slice($agents, 0, 150);
        }

        $statesDist = $allStates->groupBy(fn ($s) => strtoupper($s->current_state ?? 'SIN_DATO'))
            ->map->count()->sortDesc()->toArray();

        $agentsTalkingByQueue = [];
        foreach ($realtimeStates->where('current_state', 'TALKING') as $state) {
            $meta = $state->metadata ?? [];
            $callInfo = $meta['call_info'] ?? null;
            $queueName = 'Directa / Outbound';

            if ($callInfo && isset($callInfo['queue_name']) && ! empty($callInfo['queue_name'])) {
                $q = $callInfo['queue_name'];
                $queueName = is_array($q) ? ($q[0] ?? 'Directa / Outbound') : $q;
            }

            $agentsTalkingByQueue[$queueName] = ($agentsTalkingByQueue[$queueName] ?? 0) + 1;
        }

        $csqSummary = $realtimeRepo->getCsqRealtimeStats()
            ->map(function ($csq) use (&$agentsTalkingByQueue) {
                $csq->agents_talking = $agentsTalkingByQueue[$csq->csq_name] ?? 0;
                unset($agentsTalkingByQueue[$csq->csq_name]);

                return $csq;
            });

        foreach ($agentsTalkingByQueue as $name => $count) {
            $csqSummary->push((object) [
                'csq_name' => $name,
                'calls_waiting' => 0,
                'longest_call_in_queue' => 0,
                'service_level_short_term' => 0,
                'agents_talking' => $count,
                'total_calls_since_midnight' => 0,
                'calls_handled_since_midnight' => 0,
                'calls_abandoned_since_midnight' => 0,
            ]);
        }

        return [
            'total_scheduled' => $totalScheduled,
            'total_connected' => $totalConnected,
            'total_absent' => $totalAbsent,
            'total_exceptions' => $totalExceptions,
            'adherence' => $adherence,
            'talking' => $talking,
            'ready' => $ready,
            'not_ready' => $notReady,
            'not_ready_breakdown' => $notReadyBreakdown,
            'csq_summary' => $csqSummary ?? collect(),
            'buckets' => $buckets,
            'bucket_counts' => $bucketCounts,
            'by_team' => $byTeam,
            'team_options' => $teamOptions,
            'agents' => $agents,
            'agents_total' => $agentsTotal,
            'agents_truncated' => $agentsTruncated,
            'states_dist' => $statesDist,
            'capacity_planned' => $totalScheduled,
            'capacity_effective' => $bucketCounts['efectivos'] ?? 0,
        ];
    }

    public function render()
    {
        return view('operations::livewire.intraday-availability')
            ->layout('layouts.app', ['title' => 'Disponibilidad Intradía']);
    }
}
