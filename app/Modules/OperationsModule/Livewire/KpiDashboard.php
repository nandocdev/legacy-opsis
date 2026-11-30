<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire;

use App\Modules\AnalyticsModule\Models\DailyKpi;
use App\Modules\OperationsModule\Services\OperationsOrganizationalScopeService;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use Carbon\Carbon;
use Livewire\Component;

class KpiDashboard extends Component
{
    public string $date = '';

    public string $granularity = 'global';

    public ?int $teamId = null;

    public ?int $employeeId = null;

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    public function updatedGranularity(): void
    {
        $this->teamId = null;
        $this->employeeId = null;
    }

    public function render()
    {
        $kpi = null;
        $teams = collect();
        $employees = collect();
        $rows = collect();

        $user = auth()->user();
        $scopeService = app(OperationsOrganizationalScopeService::class);
        $visibleEmployeeIds = $user
            ? $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, null, $this->date)
            : [];
        $scopedTeamIds = $user
            ? $scopeService->resolveOperationalTeamIds((int) $user->id, $user->employee?->id)
            : [];

        if ($this->granularity === 'global') {
            $kpi = ($visibleEmployeeIds === null)
                ? DailyKpi::where('evaluation_date', $this->date)->where('granularity', 'global')->first()
                : null;
        } elseif ($this->granularity === 'team') {
            $teams = Team::whereIn('id', $scopedTeamIds === [] ? [0] : $scopedTeamIds)->orderBy('name')->get(['id', 'name']);

            if ($this->teamId && in_array((int) $this->teamId, $scopedTeamIds, true)) {
                $kpi = DailyKpi::where('evaluation_date', $this->date)
                    ->where('granularity', 'team')
                    ->where('dim_team_id', $this->teamId)
                    ->first();
            }

            $rows = DailyKpi::where('evaluation_date', $this->date)
                ->where('granularity', 'team')
                ->whereIn('dim_team_id', $scopedTeamIds === [] ? [0] : $scopedTeamIds)
                ->get();
        } elseif ($this->granularity === 'employee') {
            $employees = Employee::where('is_active', true)
                ->when($visibleEmployeeIds !== null, fn ($q) => $q->whereIn('id', $visibleEmployeeIds === [] ? [0] : $visibleEmployeeIds))
                ->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name']);

            if ($this->employeeId && ($visibleEmployeeIds === null || in_array((int) $this->employeeId, $visibleEmployeeIds, true))) {
                $kpi = DailyKpi::where('evaluation_date', $this->date)
                    ->where('granularity', 'employee')
                    ->where('dim_employee_id', $this->employeeId)
                    ->first();
            }

            $rows = DailyKpi::where('evaluation_date', $this->date)
                ->where('granularity', 'employee')
                ->whereNotNull('dim_employee_id')
                ->get()
                ->keyBy('dim_employee_id');
        }

        return view('operations::livewire.kpi-dashboard', [
            'kpi' => $kpi,
            'teams' => $teams,
            'employees' => $employees,
            'rows' => $rows,
        ])->layout('layouts.app', ['title' => 'KPIs - '.Carbon::parse($this->date)->format('d/m/Y')]);
    }
}
