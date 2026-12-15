<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\OperationsModule\Actions\CalculateRealAdherenceAction;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Contracts\Organization\PositionCatalogQueryInterface;
use App\Shared\Contracts\Schedules\DashboardScheduleQueriesInterface;
use App\Shared\Contracts\Telemetry\TelemetryRealtimeRepositoryInterface;
use App\Shared\Contracts\Telemetry\TelemetryServiceInterface;
use App\Shared\Contracts\WfmModule\ExpectedAgentStateInterface;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use App\Shared\Support\Metrics\MetricFormulas;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class RealtimeMonitoring extends Component
{
    use WithPagination;

    public array $stats = [];

    public ?int $teamId = null;

    public ?int $positionFilter = null;

    public ?string $queueFilter = null;

    public ?string $statusFilter = null;

    public ?string $reasonFilter = null;

    public ?string $expectedStateFilter = null;

    public bool $onlyActive = true;

    public string $search = '';

    public string $sortField = 'first_name';

    public string $sortDirection = 'asc';

    public ?string $quickFilter = null;

    public bool $paused = false;

    public string $density = 'compact';

    public array $quickCounts = [];

    public ?int $currentWeekId = null;

    public ?object $selectedAgent = null;

    public $agentEvents = [];

    public array $operationalSettings = [];

    public array $queueAhtGoals = [];

    public function mount(
        DashboardScheduleQueriesInterface $scheduleQueries,
        TelemetryRealtimeRepositoryInterface $realtimeRepo,
    ) {
        $this->authorize('monitorRealtime');

        $user = auth()->user();
        $employee = $user->employee;
        $isPowerUser = $user->can('viewAny', CallRecord::class);

        if ($this->teamId && ! $isPowerUser) {
            $managedUnitIds = app(WfmOrganizationalScopeService::class)
                ->resolveVisibleUnitIds((int) $user->id, $employee?->id);
            if (! in_array($this->teamId, $managedUnitIds, true)) {
                $this->teamId = null;
            }
        }

        $currentWeek = $scheduleQueries->getCurrentWeek(now()->toDateString());

        $this->currentWeekId = $currentWeek?->id;
        $this->operationalSettings = $scheduleQueries->getOperationalSettings();
        $this->queueAhtGoals = $realtimeRepo->getQueueAhtGoals()->toArray();
    }

    public function clearFilters()
    {
        $this->reset(['teamId', 'positionFilter', 'queueFilter', 'statusFilter', 'reasonFilter', 'expectedStateFilter', 'search', 'onlyActive']);
    }

    public function updatedTeamId()
    {
        $this->resetPage();
    }

    public function updatedOnlyActive()
    {
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedPositionFilter()
    {
        $this->resetPage();
    }

    public function updatedQueueFilter()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function updatedReasonFilter()
    {
        $this->resetPage();
    }

    public function updatedExpectedStateFilter()
    {
        $this->resetPage();
    }

    public function showDetails(
        int $empId,
        TelemetryRealtimeRepositoryInterface $realtimeRepo,
        CalculateRealAdherenceAction $adherenceAction,
    ) {
        $telemetryService = app(TelemetryServiceInterface::class);
        $expectedStateAction = app(ExpectedAgentStateInterface::class);

        $employee = Employee::with(['position'])->find($empId);

        if ($employee) {
            $real = $telemetryService->getBatchCurrentStates([$empId])[$empId] ?? null;
            $expected = $expectedStateAction->execute($empId);
            $assignment = app(EmployeeOrganizationalAssignmentQueryInterface::class)->getCurrentAssignment($empId);
            $unitDto = $assignment !== null
                ? app(OrganizationalUnitLookupInterface::class)->findById($assignment->organizationalUnitId)
                : null;

            try {
                $realAdherence = $adherenceAction->execute($employee, now()->startOfDay(), now()->endOfDay());
            } catch (\Throwable $th) {
                report($th);
                $realAdherence = null;
            }

            $this->selectedAgent = (object) [
                'id' => $employee->id,
                'employee_id' => $employee->id,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'team_name' => $unitDto?->name,
                'position_name' => $employee->position?->name,
                'current_state' => $real?->current_state ?? 'OFFLINE',
                'last_changed_at' => $real?->last_changed_at,
                'reason_code' => $real?->reason_code,
                'current_queue' => ($real->metadata['call_info']['queue_name'] ?? ($real->metadata['queue_name'] ?? ($real->metadata['csq_name'] ?? null))),
                'expected_state' => $expected,
                'expected_type' => $expected['type'] ?? 'OFF',
                'is_adherent' => isset($real) ? MetricFormulas::checkAdherence(strtoupper($real->current_state ?? 'OFFLINE'), $expected['type'] ?? null) : false,
                'real_adherence' => $realAdherence,
            ];

            $this->agentEvents = $realtimeRepo->getAgentHistory($empId, now()->toDateString());

            $this->dispatch('modal-show', name: 'agent-details-modal');
        }
    }

    public function sortBy(string $field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    #[On('refresh-realtime')]
    public function loadData()
    {
        $telemetryService = app(TelemetryServiceInterface::class);
        $expectedStateAction = app(ExpectedAgentStateInterface::class);

        $user = auth()->user();
        $employee = $user->employee;
        $isPowerUser = $user->can('viewAny', CallRecord::class);
        $scopeService = app(WfmOrganizationalScopeService::class);

        $query = Employee::query()
            ->with(['position']);

        if ($this->positionFilter) {
            $query->where('position_id', $this->positionFilter);
        } else {
            $query->whereIn('position_id', [1, 2, 5, 11, 13]);
        }

        if ($this->onlyActive) {
            $query->where('is_active', true);
        }

        if (! $isPowerUser) {
            $visibleIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $employee?->id);
            $query->whereIn('id', $visibleIds);
        }

        if ($this->teamId) {
            $unitEmployeeIds = $scopeService->resolveUnitEmployeeIds((int) $this->teamId, true);
            $query->whereIn('id', $unitEmployeeIds);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('first_name', 'ilike', '%'.$this->search.'%')
                    ->orWhere('last_name', 'ilike', '%'.$this->search.'%');
            });
        }

        $employees = $query->get();
        $employeeIds = $employees->pluck('id')->toArray();

        $unitMap = $this->flattenUnitNames(app(OrganizationalStructureQueryInterface::class)->getTree(true)->roots);
        $empUnitNames = [];
        foreach (app(EmployeeDirectoryQueryInterface::class)->search() as $summary) {
            if ($summary->organizationalUnitId !== null && isset($unitMap[$summary->organizationalUnitId])) {
                $empUnitNames[$summary->id] = $unitMap[$summary->organizationalUnitId];
            }
        }

        $realtimeStates = $telemetryService->getBatchCurrentStates($employeeIds);

        $expectedStates = $expectedStateAction->executeBatch($employeeIds);

        $agents = $employees->map(function ($employee) use ($realtimeStates, $expectedStates, $empUnitNames) {
            $real = $realtimeStates[$employee->id] ?? null;
            $expected = $expectedStates[$employee->id] ?? [
                'type' => 'OFF',
                'label' => 'Fuera de Jornada',
                'color' => '#6b7280',
            ];

            $currentState = strtoupper($real?->current_state ?? 'OFFLINE');
            $isAdherent = $this->calculateAdherence($currentState, $expected['type'] ?? null);
            $isLogoutOrOffline = in_array($currentState, ['OFFLINE', 'LOGOUT', 'LOGGED_OUT', 'UNKNOWN']);

            $lastChangeToday = $real?->last_changed_at
                ? Carbon::parse($real->last_changed_at)->isToday()
                : false;

            $isExpectedActive = in_array($expected['type'], ['SHIFT', 'INTRADAY']);

            $isAbsent = ($isExpectedActive && $isLogoutOrOffline && ! $lastChangeToday);
            $isDisconnected = ($isExpectedActive && $isLogoutOrOffline && $lastChangeToday);

            $lastChangeTs = $real?->last_changed_at ? Carbon::parse($real->last_changed_at)->timestamp : 0;
            $currentDuration = $lastChangeTs > 0 ? (int) max(0, now()->timestamp - $lastChangeTs) : 0;

            $alerts = $this->generateAlerts($real, $expected, $isAdherent, $isAbsent, $isDisconnected);

            return (object) [
                'id' => $employee->id,
                'emp_id' => $employee->id,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'team_name' => $empUnitNames[$employee->id] ?? null,
                'position_name' => $employee->position?->name,
                'current_state' => $currentState,
                'last_changed_at' => $real?->last_changed_at,
                'reason_code' => $real?->reason_code,
                'current_queue' => ($real->metadata['call_info']['queue_name'] ?? ($real->metadata['queue_name'] ?? ($real->metadata['csq_name'] ?? null))),
                'expected_state' => $expected,
                'expected_type' => $expected['type'] ?? 'OFF',
                'is_adherent' => $isAdherent,
                'is_absent' => $isAbsent,
                'is_disconnected' => $isDisconnected,
                'current_duration' => $currentDuration,
                'display_name' => $currentState,
                'color_hex' => null,
                'alerts' => $alerts,
            ];
        });

        $collection = $agents->filter(function ($agent) {
            if ($this->statusFilter && $agent->current_state !== $this->statusFilter) {
                return false;
            }
            if ($this->reasonFilter && $agent->reason_code !== $this->reasonFilter) {
                return false;
            }

            if ($this->expectedStateFilter) {
                if ($this->expectedStateFilter === 'ABSENT') {
                    return $agent->is_absent;
                }
                if ($agent->expected_type !== $this->expectedStateFilter) {
                    return false;
                }
            }

            return true;
        });

        $offlineStates = ['LOGOUT', 'LOGGED_OUT', 'OFFLINE', 'UNKNOWN'];
        $this->quickCounts = [
            'all' => $collection->count(),
            'adherent' => $collection->where('is_adherent', true)->count(),
            'non_adherent' => $collection->where('is_adherent', false)->count(),
            'alerts' => $collection->filter(fn ($a) => count($a->alerts) > 0)->count(),
            'disconnected' => $collection->filter(fn ($a) => in_array($a->current_state, $offlineStates, true))->count(),
        ];

        if ($this->quickFilter === 'adherent') {
            $collection = $collection->where('is_adherent', true);
        } elseif ($this->quickFilter === 'non_adherent') {
            $collection = $collection->where('is_adherent', false);
        } elseif ($this->quickFilter === 'alerts') {
            $collection = $collection->filter(fn ($a) => count($a->alerts) > 0);
        } elseif ($this->quickFilter === 'disconnected') {
            $collection = $collection->filter(fn ($a) => in_array($a->current_state, $offlineStates, true));
        }

        $descending = $this->sortDirection === 'desc';

        $collection = match ($this->sortField) {
            'agent' => $collection->sortBy(fn ($a) => mb_strtolower($a->first_name.' '.$a->last_name), SORT_NATURAL, $descending),
            'organization' => $collection->sortBy(fn ($a) => mb_strtolower(($a->team_name ?? 'zzzz').' '.($a->position_name ?? '')), SORT_NATURAL, $descending),
            'scheduled' => $collection->sortBy(fn ($a) => mb_strtolower(($a->expected_state['label'] ?? 'zzzz').' '.($a->current_state ?? '')), SORT_NATURAL, $descending),
            'adherence' => $collection->sortBy(fn ($a) => $a->is_adherent ? 1 : 0, SORT_NUMERIC, $descending),
            'alerts' => $collection->sortBy(fn ($a) => collect($a->alerts)->sum(fn ($al) => ($al['level'] ?? '') === 'critical' ? 100 : 1), SORT_NUMERIC, $descending),
            'duration' => $collection->sortBy('current_duration', SORT_NUMERIC, $descending),
            'state' => $collection->sortBy('current_state', SORT_NATURAL, $descending),
            default => $collection->sortBy($this->sortField, SORT_NATURAL, $descending),
        };

        $this->calculateStatsFromCollection($collection);

        return $collection;
    }

    private function calculateAdherence(?string $real, ?string $expectedType): bool
    {
        return MetricFormulas::checkAdherence($real, $expectedType);
    }

    private function generateAlerts($real, $expected, bool $isAdherent, bool $isAbsent = false, bool $isDisconnected = false): array
    {
        $alerts = [];
        $currentState = strtoupper($real?->current_state ?? 'OFFLINE');
        $isLogoutOrOffline = in_array($currentState, ['OFFLINE', 'LOGOUT', 'LOGGED_OUT', 'UNKNOWN']);
        $expectedType = $expected['type'] ?? 'OFF';

        if ($expectedType === 'EXCEPTION') {
            return [];
        }

        $thresholds = [
            'personal_time' => (int) ($this->operationalSettings['personal_time_threshold'] ?? 900),
            'stuck_reserved' => (int) ($this->operationalSettings['stuck_reserved_threshold'] ?? 15),
            'long_talking' => (int) ($this->operationalSettings['long_talking_threshold'] ?? 1200),
            'overtime' => (int) ($this->operationalSettings['overtime_threshold'] ?? 1800),
            'adherence_grace' => (int) ($this->operationalSettings['adherence_alert_threshold'] ?? 0),
        ];

        $lastChangeTs = $real?->last_changed_at ? Carbon::parse($real->last_changed_at)->timestamp : 0;
        $durationSeconds = $lastChangeTs > 0 ? (int) max(0, now()->timestamp - $lastChangeTs) : 0;

        if (! $isAdherent && ! $isLogoutOrOffline && $durationSeconds >= $thresholds['adherence_grace']) {
            $label = 'Fuera de Adherencia';
            if ($expectedType === 'OFF') {
                $label = 'Tiempo Extra No Prog.';
            } elseif ($expectedType === 'SHIFT' && $currentState === 'NOT_READY') {
                $label = 'Auxiliar No Prog.';
            } elseif ($expectedType === 'INTRADAY' && $currentState === 'READY') {
                $label = 'Trabajando en Pausa';
            }

            $alerts[] = [
                'type' => 'ADHERENCE',
                'label' => $label,
                'level' => 'critical',
            ];
        }

        if ($isAbsent) {
            $alerts[] = [
                'type' => 'ABSENT',
                'label' => 'Ausente en Turno',
                'level' => 'critical',
            ];
        }

        if ($isDisconnected) {
            $alerts[] = [
                'type' => 'DISCONNECTED',
                'label' => 'Agente Desconectado',
                'level' => 'critical',
            ];
        }

        if ($currentState === 'RESERVED' && $durationSeconds > $thresholds['stuck_reserved']) {
            $alerts[] = [
                'type' => 'STUCK_RESERVED',
                'label' => 'Reserved Pegado',
                'level' => 'critical',
            ];
        }

        $currentQueue = $real->metadata['queue_name'] ?? ($real->metadata['csq_name'] ?? null);
        $queueGoal = $currentQueue ? ($this->queueAhtGoals[$currentQueue] ?? null) : null;

        $talkingThreshold = $queueGoal && $queueGoal > 0 ? $queueGoal : $thresholds['long_talking'];

        if ($currentState === 'TALKING' && $durationSeconds > $talkingThreshold) {
            $alerts[] = [
                'type' => 'LONG_TALKING',
                'label' => 'Llamada Prolongada',
                'level' => 'warning',
            ];
        }

        if ($currentState === 'NOT_READY' && $expectedType === 'SHIFT' && $durationSeconds > $thresholds['personal_time']) {
            $alerts[] = [
                'type' => 'PERSONAL_TIME',
                'label' => 'Not Ready Prolongado',
                'level' => 'warning',
            ];
        }

        if ($expectedType === 'OFF' && in_array($currentState, ['READY', 'TALKING', 'WORK']) && $durationSeconds > $thresholds['overtime']) {
            $alerts[] = [
                'type' => 'OVERTIME',
                'label' => 'Exceso de Extra',
                'level' => 'warning',
            ];
        }

        return $alerts;
    }

    private function calculateStatsFromCollection($collection)
    {
        $connectedAgents = $collection->filter(function ($agent) {
            return ! in_array(strtoupper($agent->current_state), ['OFFLINE', 'LOGOUT', 'LOGGED_OUT', 'UNKNOWN']);
        });

        $this->stats = [
            'total' => $collection->count(),
            'adherent' => $collection->where('is_adherent', true)->count(),
            'non_adherent' => $collection->where('is_adherent', false)->count(),
            'ready' => $collection->where('current_state', 'READY')->count(),
            'talking' => $collection->where('current_state', 'TALKING')->count(),
            'not_ready' => $collection->where('current_state', 'NOT_READY')->count(),
            'absent_count' => $collection->where('is_absent', true)->count(),
            'disconnected_count' => $collection->where('is_disconnected', true)->count(),
            'adherence_percent' => $connectedAgents->count() > 0
                ? (int) round(($connectedAgents->where('is_adherent', true)->count() / $connectedAgents->count()) * 100)
                : 0,
            'worker_active' => $this->stats['worker_active'] ?? false,
            'worker_last_update' => $this->stats['worker_last_update'] ?? 'Nunca',
        ];
    }

    public function render(
        TelemetryRealtimeRepositoryInterface $realtimeRepo,
    ) {
        $lastUpdate = $realtimeRepo->getLatestUpdate();
        $lastUpdateCarbon = $lastUpdate ? Carbon::parse($lastUpdate) : null;
        $this->stats['worker_active'] = $lastUpdateCarbon ? $lastUpdateCarbon->diffInMinutes() < 2 : false;
        $this->stats['worker_last_update'] = $lastUpdateCarbon ? $lastUpdateCarbon->diffForHumans() : 'Nunca';

        $employee = auth()->user()->employee;
        $isPowerUser = auth()->user()->can('viewAny', CallRecord::class);

        $collection = $this->loadData();

        $perPage = 15;
        $currentPage = Paginator::resolveCurrentPage();
        $agents = new LengthAwarePaginator(
            $collection->forPage($currentPage, $perPage)->values(),
            $collection->count(),
            $perPage,
            $currentPage,
            ['path' => Paginator::resolveCurrentPath()]
        );

        $alertsFeed = $collection->flatMap(fn ($a) => collect($a->alerts)->map(fn ($al) => array_merge($al, [
            'agent_id' => $a->emp_id,
            'agent_name' => $a->first_name.' '.$a->last_name,
            'duration' => $a->current_duration,
        ])))->sortByDesc(fn ($al) => $al['level'] === 'critical')->take(12)->values();

        $queuesSummary = $collection->filter(fn ($a) => ! empty($a->current_queue))->groupBy('current_queue')->map(function ($members, $queue) {
            return [
                'queue' => $queue,
                'attending' => $members->where('current_state', 'TALKING')->count(),
                'total' => $members->count(),
                'longest' => $members->max('current_duration') ?? 0,
            ];
        })->sortByDesc('attending')->take(8)->values();

        $distribution = $collection->groupBy('current_state')->map->count()->sortDesc();

        $connected = $collection->filter(fn ($a) => ! in_array($a->current_state, ['OFFLINE', 'LOGOUT', 'LOGGED_OUT', 'UNKNOWN'], true));
        $expectedShift = $collection->where('expected_type', 'SHIFT')->count();
        $alertsCritical = $collection->flatMap(fn ($a) => $a->alerts)->where('level', 'critical')->count();
        $alertsTotal = $collection->flatMap(fn ($a) => $a->alerts)->count();

        return view('operations::livewire.realtime-monitoring', [
            'agents' => $agents,
            'alertsFeed' => $alertsFeed,
            'queuesSummary' => $queuesSummary,
            'distribution' => $distribution,
            'connectedCount' => $connected->count(),
            'expectedShiftCount' => $expectedShift,
            'alertsCritical' => $alertsCritical,
            'alertsTotal' => $alertsTotal,
            'teams' => collect(
                app(WfmOrganizationalScopeService::class)->resolveVisibleUnits(
                    (int) auth()->id(),
                    $employee?->id,
                    $isPowerUser ? 'operations.view' : null
                )
            )->map(static fn ($unit): object => (object) [
                'id' => $unit->id,
                'name' => "{$unit->code} · {$unit->name}",
            ]),
            'positions' => app(PositionCatalogQueryInterface::class)->getAll(false),
            'queues' => $realtimeRepo->getAllQueues(),
            'reasons' => $realtimeRepo->getDistinctReasonCodes(),
            'expectedStateOptions' => [
                'SHIFT' => 'En Turno',
                'INTRADAY' => 'Actividad Programada',
                'EXCEPTION' => 'Excepción/Permiso',
                'ABSENT' => 'Ausentes',
                'OFF' => 'Fuera de Jornada',
            ],
        ]);
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, string>
     */
    private function flattenUnitNames(array $nodes): array
    {
        $map = [];
        foreach ($nodes as $node) {
            $map[$node->unit->id] = $node->unit->name;
            if ($node->children !== []) {
                $map += $this->flattenUnitNames($node->children);
            }
        }

        return $map;
    }
}
