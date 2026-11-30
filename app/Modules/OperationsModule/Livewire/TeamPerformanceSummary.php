<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire;

use App\Modules\OperationsModule\Actions\GetEmployeePerformanceAction;
use App\Modules\OperationsModule\Services\OperationsOrganizationalScopeService;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\Team;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use App\Shared\Support\Metrics\MetricFormulas;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class TeamPerformanceSummary extends Component
{
    #[Url]
    public ?int $teamId = null;

    #[Url]
    public string $selectedDate = '';

    #[Url]
    public string $view = 'summary';

    #[Url]
    public string $sortField = 'operator';

    #[Url]
    public string $sortDirection = 'asc';

    public array $teamPerformance = [];

    public array $teamTotals = [
        'utilization' => 0,
        'productivity' => 0,
        'total_productive' => 0,
        'total_connected' => 0,
        'total_calls' => 0,
        'absenteeism' => 0,
        'absent_count' => 0,
        'exception_count' => 0,
    ];

    public function mount(): void
    {
        $this->selectedDate = now()->toDateString();

        $user = auth()->user();
        $employee = $user->employee;

        if (! $employee) {
            return;
        }

        $scopeService = app(OperationsOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id);

        $managedIds = $context->allowsAll()
            ? null
            : $scopeService->resolveOperationalTeamIds((int) $user->id, (int) $employee->id);

        // Validar acceso al teamId si viene por URL
        if ($this->teamId && $managedIds !== null && ! in_array($this->teamId, $managedIds, true)) {
            $this->teamId = null;
        }

        if ($this->teamId === null) {
            $this->teamId = $employee->currentTeamMember()->value('team_id') ?? $employee->team_id;
            if ($this->teamId && $managedIds !== null && ! in_array((int) $this->teamId, $managedIds, true)) {
                $this->teamId = $managedIds[0] ?? null;
            }
        }

        $this->loadTeamPerformance(app(GetEmployeePerformanceAction::class));
    }

    public function updatedTeamId(): void
    {
        $this->loadTeamPerformance(app(GetEmployeePerformanceAction::class));
    }

    public function updatedSelectedDate(): void
    {
        $this->loadTeamPerformance(app(GetEmployeePerformanceAction::class));
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->loadTeamPerformance(app(GetEmployeePerformanceAction::class));
    }

    #[Computed]
    public function teams(): Collection
    {
        $user = auth()->user();
        $employee = $user->employee;

        if (! $employee) {
            return collect();
        }

        $scopeService = app(OperationsOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id);

        if ($context->allowsAll()) {
            return Team::active()->orderBy('name')->get();
        }

        $managedIds = $scopeService->resolveOperationalTeamIds((int) $user->id, (int) $employee->id);

        return Team::whereIn('id', $managedIds === [] ? [0] : $managedIds)
            ->active()
            ->orderBy('name')
            ->get();
    }

    public function loadTeamPerformance(GetEmployeePerformanceAction $action): void
    {
        if (! $this->teamId) {
            $this->teamPerformance = [];
            $this->resetTotals();

            return;
        }

        $user = auth()->user();
        $visibleIds = $user
            ? app(OperationsOrganizationalScopeService::class)->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, null, $this->selectedDate)
            : [];

        $employees = Employee::whereHas('currentTeamMember', fn ($q) => $q->where('team_id', $this->teamId)->where('is_active', true))
            ->when($visibleIds !== null, fn ($q) => $q->whereIn('id', $visibleIds === [] ? [0] : $visibleIds))
            ->active()
            ->orderBy('first_name')
            ->get();

        $date = Carbon::parse($this->selectedDate);
        $data = [];

        $totalUtil = 0;
        $totalProd = 0;
        $tp = 0;
        $tc = 0;
        $calls = 0;
        $presentCount = 0;
        $absentCount = 0;
        $exceptionCount = 0;
        $totalEmployees = $employees->count();

        foreach ($employees as $employee) {
            $performance = $action->execute($employee, $date);
            $perfArray = $performance->toArray();

            $data[] = [
                'employee' => [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'avatar' => $employee->avatar_url,
                ],
                'performance' => $perfArray,
            ];

            $metrics = $perfArray['metrics'];
            $attendance = $perfArray['attendance'];

            if ($attendance['status'] === 'ausente') {
                $absentCount++;
            } elseif ($attendance['status'] === 'excepción') {
                $exceptionCount++;
            } else {
                $totalUtil += $metrics['utilization_percentage'];
                $totalProd += $metrics['productivity_percentage'];
                $tp += $metrics['total_productive_minutes'];
                $tc += $metrics['total_connected_minutes'];
                $presentCount++;
            }

            foreach ($perfArray['queues'] as $queue) {
                $calls += $queue['total_calls'];
            }
        }

        // Aplicar ordenamiento
        usort($data, function ($a, $b) {
            $direction = $this->sortDirection === 'asc' ? 1 : -1;

            return match ($this->sortField) {
                'productivity' => ($a['performance']['metrics']['productivity_percentage'] <=> $b['performance']['metrics']['productivity_percentage']) * $direction,
                'utilization' => ($a['performance']['metrics']['utilization_percentage'] <=> $b['performance']['metrics']['utilization_percentage']) * $direction,
                default => strnatcasecmp($a['employee']['full_name'], $b['employee']['full_name']) * $direction,
            };
        });

        $this->teamPerformance = $data;

        $this->teamTotals = [
            'utilization' => $presentCount > 0 ? round($totalUtil / $presentCount, 1) : 0,
            'productivity' => $presentCount > 0 ? round($totalProd / $presentCount, 1) : 0,
            'total_productive' => $tp,
            'total_connected' => $tc,
            'total_calls' => $calls,
            // Ausentismo: (Ausencias Injustificadas) / (Total - Excepciones Programadas)
            'absenteeism' => ($totalEmployees - $exceptionCount) > 0
                ? round(($absentCount / ($totalEmployees - $exceptionCount)) * 100, 1)
                : 0,
            'absent_count' => $absentCount,
            'exception_count' => $exceptionCount,
            'total_employees' => $totalEmployees,
        ];
    }

    private function resetTotals(): void
    {
        $this->teamTotals = [
            'utilization' => 0,
            'productivity' => 0,
            'total_productive' => 0,
            'total_connected' => 0,
            'total_calls' => 0,
            'absenteeism' => 0,
            'absent_count' => 0,
            'exception_count' => 0,
            'total_employees' => 0,
        ];
    }

    public function formatMinutes(float $minutes): string
    {
        return MetricFormulas::formatDuration((int) round($minutes * 60));
    }

    public function render()
    {
        $unitResponsible = null;
        if ($this->teamId) {
            $memberEmployeeIds = Employee::whereHas('currentTeamMember', fn ($q) => $q->where('team_id', $this->teamId)->where('is_active', true))
                ->pluck('id');
            $unitId = $memberEmployeeIds->isNotEmpty()
                ? EmployeeOrganizationalAssignment::activeAt($this->selectedDate)
                    ->whereIn('employee_id', $memberEmployeeIds)
                    ->value('organizational_unit_id')
                : null;
            if ($unitId !== null) {
                $unitResponsible = app(OrganizationalUnitResponsibilityQueryInterface::class)
                    ->getCurrentResponsible((int) $unitId, $this->selectedDate);
            }
        }

        return view('operations::livewire.team-performance-summary', [
            'teams' => $this->teams,
            'unitResponsible' => $unitResponsible,
        ])->layout('layouts.app');
    }
}
