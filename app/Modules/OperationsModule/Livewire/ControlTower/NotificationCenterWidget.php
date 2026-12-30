<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire\ControlTower;

use App\Modules\AnalyticsModule\Models\ForecastScenario;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Models\IntradayActivity;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Shared\Contracts\Telemetry\TelemetryRealtimeRepositoryInterface;
use App\Shared\Support\Metrics\ServiceQualityMetrics;
use Carbon\Carbon;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class NotificationCenterWidget extends Component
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
        $today = Carbon::parse($this->selectedDate);
        $notifications = collect();

        $latestForecast = ForecastScenario::whereHas('version', fn ($q) => $q->where('status', 'published'))
            ->latest()->first();
        if ($latestForecast) {
            $notifications->push(['icon' => 'chart-bar', 'text' => 'Nueva versión de Forecast publicada', 'time' => $latestForecast->created_at->diffForHumans()]);
        }

        $callStats = CallRecord::whereDate('ivr_started_at', $today)
            ->selectRaw('COUNT(*) as total_offered, SUM(CASE WHEN contact_disposition = 2 AND queue_time <= 20 THEN 1 ELSE 0 END) as sla_calls')
            ->first();
        $slaPct = ServiceQualityMetrics::serviceLevel((int) $callStats->sla_calls, (int) $callStats->total_offered);
        if ($slaPct >= 90) {
            $notifications->push(['icon' => 'check-circle', 'text' => "SLA recuperado ({$slaPct}%)", 'time' => 'Ahora']);
        }

        $futureActivities = IntradayActivity::whereHas('activityType', fn ($q) => $q->where('name', 'like', '%coach%'))
            ->whereRaw('lower(time_range)::date = ?', [$today->toDateString()])->count();
        if ($futureActivities > 0) {
            $notifications->push(['icon' => 'academic-cap', 'text' => "{$futureActivities} coaching(s) programados hoy", 'time' => 'Hoy']);
        }

        // Cobertura por equipo: una sola pasada (evita N+1: antes 3 queries por equipo).
        $teams = Team::where('is_active', true)->get();
        $teamIds = $teams->pluck('id');

        $employees = Employee::where('is_active', true)
            ->whereIn('team_id', $teamIds)
            ->get(['id', 'team_id']);
        $employeeTeamMap = $employees->pluck('team_id', 'id');

        $scheduledByTeam = WeeklyScheduleAssignment::query()
            ->join('employees', 'employees.id', '=', 'weekly_schedule_assignments.employee_id')
            ->join('weekly_schedules', 'weekly_schedules.id', '=', 'weekly_schedule_assignments.weekly_schedule_id')
            ->where('employees.is_active', true)
            ->whereIn('employees.team_id', $teamIds)
            ->where('weekly_schedule_assignments.day_of_week', now()->dayOfWeekIso)
            ->where('weekly_schedule_assignments.is_replaced', false)
            ->where('weekly_schedules.week_start_date', '<=', $today->toDateString())
            ->where('weekly_schedules.week_end_date', '>=', $today->toDateString())
            ->selectRaw('employees.team_id, COUNT(DISTINCT weekly_schedule_assignments.employee_id) as scheduled_count')
            ->groupBy('employees.team_id')
            ->pluck('scheduled_count', 'team_id');

        $states = app(TelemetryRealtimeRepositoryInterface::class)
            ->getRealtimeStates($employees->pluck('id')->toArray());
        $connectedByTeam = $states
            ->whereNotIn('current_state', ['LOGOUT', 'OFFLINE', 'UNKNOWN'])
            ->groupBy(fn ($s) => $employeeTeamMap[$s->employee_id] ?? null)
            ->map->count();

        foreach ($teams as $team) {
            $scheduledCount = (int) ($scheduledByTeam[$team->id] ?? 0);
            $required = max(1, (int) round($scheduledCount * 0.85));
            $connected = (int) ($connectedByTeam[$team->id] ?? 0);

            if ($connected < $required) {
                $notifications->push(['icon' => 'exclamation-triangle', 'text' => "{$team->name} sin cobertura suficiente", 'time' => 'Ahora']);
            }
        }

        return view('operations::livewire.control-tower.notification-center-widget', [
            'notifications' => $notifications->take(5),
        ]);
    }
}
