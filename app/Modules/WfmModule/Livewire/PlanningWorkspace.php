<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Actions\PublishWeeklyScheduleAction;
use App\Modules\WfmModule\Models\IntradayActivity;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Services\ScheduleValidationService;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class PlanningWorkspace extends Component
{
    public ?int $weekId = null;

    public string $tab = 'resumen';

    public ?int $teamId = null;

    public ?int $unitId = null;

    public ?int $employeeId = null;

    public array $validation = [];

    public bool $showPublishModal = false;

    public function mount(?int $week = null): void
    {
        if ($week) {
            $this->weekId = $week;
        } else {
            $today = Carbon::now()->toDateString();
            $current = WeeklySchedule::where('week_start_date', '<=', $today)
                ->where('week_end_date', '>=', $today)
                ->first()
                ?? WeeklySchedule::where('status', 'draft')->orderBy('week_start_date', 'desc')->first()
                ?? WeeklySchedule::orderBy('week_start_date', 'desc')->first();

            $this->weekId = $current?->id;
        }

        $this->validation = [];
    }

    public function selectWeek($weekId): void
    {
        $this->weekId = $weekId ? (int) $weekId : null;
        $this->teamId = null;
        $this->unitId = null;
        $this->employeeId = null;
        $this->validation = [];
        $this->showPublishModal = false;
    }

    public function stepWeek(int $direction): void
    {
        $ids = WeeklySchedule::orderBy('week_start_date', 'asc')->pluck('id')->values();
        $pos = $ids->search($this->weekId);

        if ($pos === false) {
            return;
        }

        $next = $ids->get($pos + $direction);

        if ($next) {
            $this->selectWeek((int) $next);
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['resumen', 'equipos', 'equipo', 'colaboradores', 'importar'], true)) {
            $this->tab = $tab;
        }
    }

    #[On('workspace-open-team')]
    public function openTeam(int $teamId): void
    {
        $this->teamId = $teamId;
        $this->employeeId = null;
        $this->tab = 'equipo';
    }

    #[On('workspace-open-employee')]
    public function openEmployee(int $teamId, int $employeeId): void
    {
        $this->teamId = $teamId;
        $this->employeeId = $employeeId;
        $this->tab = 'colaboradores';
    }

    public function updatedUnitId(): void
    {
        $this->teamId = null;
        $this->employeeId = null;
    }

    private function scopedTeamIds(): array
    {
        $user = Auth::user();
        $employee = $user->employee;
        $scopeService = app(WfmOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id, 'schedules.view_all');

        if ($context->allowsAll()) {
            return Team::active()->pluck('id')->map(fn ($id) => (int) $id)->toArray();
        }

        $visibleEmployeeIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $employee?->id, 'schedules.view_all');

        if ($visibleEmployeeIds === []) {
            return [];
        }

        return Team::active()
            ->whereHas('members', fn ($mq) => $mq->where('is_active', true)->whereIn('employee_id', $visibleEmployeeIds))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->toArray();
    }

    private function scopedUnits()
    {
        $user = Auth::user();
        $employee = $user->employee;
        $scopeService = app(WfmOrganizationalScopeService::class);

        $visibleUnits = $scopeService->resolveVisibleUnits((int) $user->id, $employee?->id, 'schedules.view_all');

        $ids = array_map(fn ($u) => (int) $u->id, $visibleUnits);

        if ($ids === []) {
            return OrganizationalUnit::whereRaw('1 = 0');
        }

        return OrganizationalUnit::where('is_active', true)->whereIn('id', $ids)->orderBy('name');
    }

    private function scopedEmployees()
    {
        $user = Auth::user();
        $scopeService = app(WfmOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id, 'schedules.view_all');

        if ($context->allowsAll()) {
            return Employee::query()->active();
        }

        $scopedIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, 'schedules.view_all');

        if ($scopedIds === []) {
            return Employee::query()->whereRaw('1 = 0');
        }

        return Employee::query()->active()->whereIn('id', $scopedIds);
    }

    public function kpis(): array
    {
        $week = WeeklySchedule::find($this->weekId);

        if (! $week) {
            return [];
        }

        $employeeIds = (clone $this->scopedEmployees())->pluck('id')->toArray();

        $assignments = WeeklyScheduleAssignment::where('weekly_schedule_id', $week->id)
            ->whereIn('employee_id', $employeeIds)
            ->get();

        $assignedIds = $assignments->pluck('employee_id')->unique();
        $considered = count($employeeIds);
        $assigned = $assignedIds->count();

        $byTeam = Employee::whereIn('employees.id', $assignedIds)
            ->join('teams', 'teams.id', '=', 'employees.team_id')
            ->selectRaw('teams.name as team, COUNT(*) as total')
            ->groupBy('teams.name')
            ->orderByDesc('total')
            ->take(8)
            ->get()
            ->toArray();

        $scheduleIds = $assignments->pluck('schedule_id')->filter()->unique();
        $scheduleNames = $scheduleIds->isNotEmpty()
            ? Schedule::whereIn('id', $scheduleIds)->pluck('name', 'id')
            : collect();
        $byShift = $assignments->groupBy('schedule_id')->map(fn ($group, $sid) => [
            'name' => $scheduleNames[$sid] ?? 'Sin turno',
            'total' => $group->count(),
        ])->sortByDesc('total')->take(8)->values()->toArray();

        return [
            'considered' => $considered,
            'assigned' => $assigned,
            'unassigned' => max(0, $considered - $assigned),
            'shifts' => $assignments->count(),
            'conflicts' => count($this->validation['errors'] ?? []) + count($this->validation['warnings'] ?? []),
            'validated' => ! empty($this->validation),
            'coverage' => $considered > 0 ? round(($assigned / $considered) * 100, 1) : 0,
            'scheduled_ids' => $assignedIds->all(),
            'by_team' => $byTeam,
            'by_shift' => $byShift,
        ];
    }

    private function validationHash(): ?string
    {
        if (! $this->weekId) {
            return null;
        }

        $week = WeeklySchedule::find($this->weekId);

        if (! $week) {
            return null;
        }

        $agg = WeeklyScheduleAssignment::where('weekly_schedule_id', $this->weekId)
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as latest')
            ->first();

        $weekStart = $week->week_start_date->copy()->startOfDay()->toIso8601String();
        $weekEnd = $week->week_end_date->copy()->endOfDay()->toIso8601String();

        $exAgg = ScheduleException::where('start_at', '<=', $weekEnd)
            ->where('end_at', '>=', $weekStart)
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as latest')
            ->first();

        $inAgg = IntradayActivity::whereRaw('time_range && tstzrange(?, ?)', [$weekStart, $weekEnd])
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as latest')
            ->first();

        return md5(implode('|', [
            $agg->total ?? 0,
            $agg->latest ?? '',
            $exAgg->total ?? 0,
            $exAgg->latest ?? '',
            $inAgg->total ?? 0,
            $inAgg->latest ?? '',
        ]));
    }

    public function runValidation(ScheduleValidationService $service): void
    {
        $week = WeeklySchedule::find($this->weekId);

        if (! $week) {
            return;
        }

        $errors = [];
        $warnings = [];

        for ($day = 1; $day <= 7; $day++) {
            $date = $week->week_start_date->copy()->addDays($day - 1)->toDateString();

            foreach ($service->detectScheduleConflicts($date) as $conflict) {
                $entry = array_merge($conflict, ['date' => $date]);
                if (($conflict['type'] ?? '') === 'shift_exception_collision') {
                    $errors[] = $entry;
                } else {
                    $warnings[] = $entry;
                }
            }
        }

        $kpis = $this->kpis();

        $assignedIds = collect($kpis['scheduled_ids'] ?? []);
        $employeeIds = $this->scopedEmployees()->pluck('id')->toArray();
        foreach (array_diff($employeeIds, $assignedIds->all()) as $missingId) {
            $warnings[] = [
                'type' => 'missing_assignment',
                'employee_name' => 'ID '.$missingId,
                'date' => $week->week_start_date->toDateString(),
                'message' => 'Colaborador sin asignación en la semana.',
            ];
        }

        $invalid = WeeklyScheduleAssignment::where('weekly_schedule_id', $week->id)->get()->filter(function ($a) use ($service) {
            if (empty($a->start_time) || empty($a->end_time)) {
                return true;
            }

            try {
                return ! $service->validateTimes((string) $a->start_time, (string) $a->end_time);
            } catch (\Throwable $th) {
                return true;
            }
        });

        foreach ($invalid as $assignment) {
            $errors[] = [
                'type' => 'invalid_times',
                'employee_name' => 'ID '.$assignment->employee_id,
                'date' => $week->week_start_date->copy()->addDays($assignment->day_of_week - 1)->toDateString(),
                'message' => 'Horario inválido (inicio posterior al fin o incompleto).',
            ];
        }

        $this->validation = [
            'ran_at' => now()->format('d/m/Y H:i:s'),
            'hash' => $this->validationHash(),
            'errors' => $errors,
            'warnings' => $warnings,
        ];

        if (empty($errors) && empty($warnings)) {
            \Flux::toast('Validación completada: sin conflictos detectados.', variant: 'success');
        } else {
            \Flux::toast('Validación completada: '.count($errors).' errores, '.count($warnings).' advertencias.', variant: 'warning');
        }
    }

    public function needsRevalidation(): bool
    {
        if (empty($this->validation)) {
            return true;
        }

        return $this->validation['hash'] !== $this->validationHash();
    }

    public function openPublish(): void
    {
        $this->authorize('schedules.manage');
        $this->showPublishModal = true;
    }

    #[On('import-applied')]
    public function onImportApplied(): void
    {
        $this->validation = [];
        \Flux::toast('Importación aplicada a la semana. Ejecute la validación antes de publicar.', variant: 'info');
    }

    public function publishWeek(PublishWeeklyScheduleAction $action): void
    {
        $this->authorize('schedules.manage');

        if (! empty($this->validation['errors'])) {
            \Flux::toast('Hay errores bloqueantes. Resuélvalos antes de publicar.', variant: 'danger');

            return;
        }

        if ($this->needsRevalidation()) {
            \Flux::toast('Ejecute la validación antes de publicar.', variant: 'warning');

            return;
        }

        try {
            $action->execute((int) $this->weekId);
            $this->showPublishModal = false;
            \Flux::toast('Semana publicada exitosamente.', variant: 'success');
        } catch (\Throwable $e) {
            \Flux::toast($e->getMessage(), variant: 'danger');
        }
    }

    public function publishSummary(): array
    {
        $week = WeeklySchedule::find($this->weekId);

        if (! $week) {
            return [];
        }

        $employeeIds = $this->scopedEmployees()->pluck('id')->toArray();

        $assignments = WeeklyScheduleAssignment::where('weekly_schedule_id', $week->id)
            ->whereIn('employee_id', $employeeIds)
            ->get();

        $teamIds = Employee::whereIn('id', $assignments->pluck('employee_id')->unique())->pluck('team_id')->unique()->filter();

        return [
            'period' => $week->week_start_date->format('d M, Y').' – '.$week->week_end_date->format('d M, Y'),
            'status' => $week->status,
            'published_at' => $week->published_at?->format('d/m/Y H:i'),
            'teams' => $teamIds->count(),
            'employees' => $assignments->pluck('employee_id')->unique()->count(),
            'assignments' => $assignments->count(),
            'errors' => count($this->validation['errors'] ?? []),
            'warnings' => count($this->validation['warnings'] ?? []),
            'validated_at' => $this->validation['ran_at'] ?? null,
            'stale' => $this->needsRevalidation(),
        ];
    }

    public function render()
    {
        $week = $this->weekId ? WeeklySchedule::find($this->weekId) : null;

        $weeks = WeeklySchedule::orderBy('week_start_date', 'desc')->take(12)->get();

        $units = $this->scopedUnits()->get();

        if ($this->unitId) {
            $unitEmployeeIds = Employee::active()
                ->whereHas('currentOrganizationalAssignment', fn ($q) => $q->where('organizational_unit_id', $this->unitId)->whereNull('valid_until'))
                ->pluck('id')
                ->toArray();
            $teamIds = Employee::whereIn('id', $unitEmployeeIds)->pluck('team_id')->unique()->filter()->values()->toArray();
            $teams = Team::with('supervisor')->whereIn('id', $teamIds)->active()->orderBy('name')->get();
        } else {
            $teams = Team::with('supervisor')->whereIn('id', $this->scopedTeamIds())->active()->orderBy('name')->get();
        }

        $employees = collect();
        if ($this->teamId) {
            $employees = Employee::active()
                ->whereHas('currentTeamMember', fn ($q) => $q->where('team_id', $this->teamId)->where('is_active', true))
                ->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name']);
        }

        $selectedTeam = $this->teamId ? Team::find($this->teamId) : null;
        $selectedUnitResponsible = null;
        if ($selectedTeam && $selectedTeam->organizational_unit_id && $week) {
            $selectedUnitResponsible = app(OrganizationalUnitResponsibilityQueryInterface::class)
                ->getCurrentResponsible((int) $selectedTeam->organizational_unit_id, $week->week_start_date->toDateString());
        }

        return view('wfm::livewire.planning-workspace', [
            'week' => $week,
            'weeks' => $weeks,
            'teams' => $teams,
            'units' => $units,
            'employees' => $employees,
            'selectedTeam' => $selectedTeam,
            'selectedUnitResponsible' => $selectedUnitResponsible,
            'selectedEmployee' => $this->employeeId ? Employee::find($this->employeeId) : null,
            'kpis' => $this->kpis(),
            'summary' => $this->publishSummary(),
            'staleValidation' => $this->needsRevalidation(),
        ])->layout('layouts.app', ['title' => 'Planificación Semanal']);
    }
}
