<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire\ControlTower;

use App\Modules\OperationsModule\Models\AgentIntervalMetric;
use App\Modules\PersonnelModule\Models\Team;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class TeamPerformanceWidget extends Component
{
    public array $employeeIds = [];

    public string $selectedDate;

    public function placeholder()
    {
        return '<div class="h-48 bg-wfm-soft border border-wfm-hairline rounded-md animate-pulse"></div>';
    }

    public function mount(string $selectedDate): void
    {
        $this->selectedDate = $selectedDate;
    }

    public function render()
    {
        $today = $this->selectedDate;

        $teams = Team::where('is_active', true)
            ->withCount(['employees' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->filter(fn ($team) => $team->employees_count > 0);

        $teamIds = $teams->pluck('id');

        // Una sola consulta agregada por equipo (evita N+1: antes 2 queries por equipo).
        $metricsByTeam = collect();
        if ($teamIds->isNotEmpty()) {
            try {
                $metricsByTeam = AgentIntervalMetric::query()
                    ->join('employees', 'employees.id', '=', 'agent_interval_metrics.employee_id')
                    ->whereIn('employees.team_id', $teamIds)
                    ->where('employees.is_active', true)
                    ->whereDate('agent_interval_metrics.interval_start', $today)
                    ->groupBy('employees.team_id')
                    ->selectRaw('
                        employees.team_id,
                        AVG(agent_interval_metrics.occupancy) as avg_occupancy,
                        AVG(agent_interval_metrics.adherence) as avg_adherence,
                        SUM(agent_interval_metrics.calls_handled) as total_calls
                    ')
                    ->get()
                    ->keyBy('team_id');
            } catch (QueryException $e) {
                $metricsByTeam = collect();
            }
        }

        $result = $teams->map(function ($team) use ($metricsByTeam) {
            $m = $metricsByTeam->get($team->id);

            $occupancy = $m && $m->avg_occupancy ? round((float) $m->avg_occupancy, 1) : 0;
            $adherence = $m && $m->avg_adherence ? round((float) $m->avg_adherence, 1) : 0;

            $occupancyClass = match (true) {
                $occupancy >= 85 && $occupancy <= 92 => 'text-green-600 dark:text-green-400',
                $occupancy > 92 => 'text-yellow-600 dark:text-yellow-400',
                $occupancy > 0 => 'text-red-600 dark:text-red-400',
                default => 'text-zinc-400',
            };

            return [
                'id' => $team->id,
                'name' => $team->name,
                'members' => $team->employees_count,
                'occupancy' => $occupancy,
                'adherence' => $adherence,
                'calls' => $m ? (int) $m->total_calls : 0,
                'occupancyClass' => $occupancyClass,
            ];
        })
            ->sortByDesc('calls')
            ->values()
            ->take(8);

        $hasData = $result->contains(fn (array $team): bool => $team['calls'] > 0
            || $team['occupancy'] > 0
            || $team['adherence'] > 0);

        if (! $hasData) {
            $result = collect();
        }

        return view('operations::livewire.control-tower.team-performance-widget', [
            'teams' => $result,
            'hasData' => $hasData,
        ]);
    }
}
