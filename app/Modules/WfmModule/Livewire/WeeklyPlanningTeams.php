<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\WfmModule\Actions\AssignTeamWeeklyScheduleAction;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyTeamAssignment;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use Livewire\Component;

class WeeklyPlanningTeams extends Component
{
    public WeeklySchedule $week;

    public bool $embedded = false;

    public array $teamSchedules = [];

    public array $teamStart = [];

    public array $teamEnd = [];

    public array $teamLunch = [];

    public array $teamBreak = [];

    public array $unitSchedules = [];

    public array $unitStart = [];

    public array $unitEnd = [];

    public array $unitLunch = [];

    public array $unitBreak = [];

    public function mount(WeeklySchedule $week): void
    {
        $this->week = $week;
        $this->loadTeamSchedules();
    }

    public function openTeam(int $teamId): void
    {
        $this->dispatch('workspace-open-team', teamId: $teamId);
    }

    public function loadTeamSchedules(): void
    {
        $this->teamSchedules = [];
        $this->teamStart = [];
        $this->teamEnd = [];
        $this->teamLunch = [];
        $this->teamBreak = [];
        $this->unitSchedules = [];
        $this->unitStart = [];
        $this->unitEnd = [];
        $this->unitLunch = [];
        $this->unitBreak = [];

        $assignments = WeeklyTeamAssignment::where('weekly_schedule_id', $this->week->id)
            ->where('day_of_week', 1)
            ->get();

        foreach ($assignments as $assignment) {
            if ($assignment->organizational_unit_id) {
                $key = 'u'.$assignment->organizational_unit_id;
                $this->unitSchedules[$key] = $assignment->schedule_id;
                $this->unitStart[$key] = $this->formatTime($assignment->start_time);
                $this->unitEnd[$key] = $this->formatTime($assignment->end_time);
                $this->unitLunch[$key] = $this->formatTime($assignment->lunch_start_time);
                $this->unitBreak[$key] = $this->formatTime($assignment->break_start_time);
            }

            if ($assignment->team_id) {
                $this->teamSchedules[$assignment->team_id] = $assignment->schedule_id;
                $this->teamStart[$assignment->team_id] = $this->formatTime($assignment->start_time);
                $this->teamEnd[$assignment->team_id] = $this->formatTime($assignment->end_time);
                $this->teamLunch[$assignment->team_id] = $this->formatTime($assignment->lunch_start_time);
                $this->teamBreak[$assignment->team_id] = $this->formatTime($assignment->break_start_time);
            }
        }
    }

    private function formatTime($time): ?string
    {
        if (! $time) {
            return null;
        }

        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return substr((string) $time, 0, 5);
    }

    public function updated($property, $value): void
    {
        if (str_starts_with($property, 'teamSchedules.') && $value) {
            $teamId = explode('.', $property)[1];
            $schedule = Schedule::find($value);
            if ($schedule) {
                $this->teamStart[$teamId] = $this->formatTime($schedule->start_time);
                $this->teamEnd[$teamId] = $this->formatTime($schedule->end_time);
            }
        }

        if (str_starts_with($property, 'unitSchedules.') && $value) {
            $unitKey = explode('.', $property)[1];
            $schedule = Schedule::find($value);
            if ($schedule) {
                $this->unitStart[$unitKey] = $this->formatTime($schedule->start_time);
                $this->unitEnd[$unitKey] = $this->formatTime($schedule->end_time);
            }
        }
    }

    public function assignToTeam(int $teamId, AssignTeamWeeklyScheduleAction $action): void
    {
        $this->authorize('schedules.manage');

        $scheduleId = $this->teamSchedules[$teamId] ?? null;
        $startTime = $this->teamStart[$teamId] ?? null;
        $endTime = $this->teamEnd[$teamId] ?? null;
        $lunchStart = $this->teamLunch[$teamId] ?? null;
        $breakStart = $this->teamBreak[$teamId] ?? null;

        if (! $scheduleId) {
            \Flux::toast('Seleccione un turno.', variant: 'danger');

            return;
        }

        $action->execute($this->week->id, $teamId, (int) $scheduleId, $lunchStart, $breakStart, $startTime, $endTime);

        $this->loadTeamSchedules();

        \Flux::toast('Horario asignado al equipo y miembros.');
    }

    public function assignToUnit(int $unitId, AssignTeamWeeklyScheduleAction $action): void
    {
        $this->authorize('schedules.manage');

        $key = 'u'.$unitId;
        $scheduleId = $this->unitSchedules[$key] ?? null;
        $startTime = $this->unitStart[$key] ?? null;
        $endTime = $this->unitEnd[$key] ?? null;
        $lunchStart = $this->unitLunch[$key] ?? null;
        $breakStart = $this->unitBreak[$key] ?? null;

        if (! $scheduleId) {
            \Flux::toast('Seleccione un turno.', variant: 'danger');

            return;
        }

        $action->executeForUnit($this->week->id, $unitId, (int) $scheduleId, $lunchStart, $breakStart, $startTime, $endTime);

        $this->loadTeamSchedules();

        \Flux::toast('Horario asignado a la unidad organizacional y miembros.');
    }

    public function render()
    {
        $user = auth()->user();
        $employee = $user->employee;

        $scopeService = app(WfmOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id, 'schedules.view_all');

        $visibleUnits = $scopeService->resolveVisibleUnits((int) $user->id, $employee?->id, 'schedules.view_all');
        $visibleUnitIds = array_map(fn ($u) => $u->id, $visibleUnits);

        $unitsQuery = OrganizationalUnit::where('is_active', true);
        if (! $context->allowsAll()) {
            $unitsQuery->whereIn('id', $visibleUnitIds === [] ? [0] : $visibleUnitIds);
        }
        $units = $unitsQuery->orderBy('name')->get();

        return view('wfm::livewire.weekly-planning-teams', [
            'units' => $units,
            'schedules' => Schedule::where('is_active', true)->orderBy('name')->get(),
            'days' => [
                1 => __('Lunes'),
                2 => __('Martes'),
                3 => __('Miércoles'),
                4 => __('Jueves'),
                5 => __('Viernes'),
                6 => __('Sábado'),
                7 => __('Domingo'),
            ],
        ]);
    }
}
