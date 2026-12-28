<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Actions\AssignTeamWeeklyScheduleAction;
use App\Modules\WfmModule\Actions\UpdateEmployeeDayAssignmentAction;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Models\WeeklyTeamAssignment;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class TeamWeeklyPlanning extends Component
{
    use WithPagination;

    public WeeklySchedule $week;

    public Team $team;

    public bool $embedded = false;

    // Estado del modal de edición individual
    public bool $showEditModal = false;

    public ?int $selectedAssignmentId = null;

    public ?int $selectedDayOfWeek = null;

    public array $editForm = [
        'schedule_id' => null,
        'start_time' => null,
        'end_time' => null,
        'lunch_start_time' => null,
        'break_start_time' => null,
    ];

    // Estado del modal de copia de día
    public bool $showCopyModal = false;

    public ?int $copySourceDay = null;

    public ?int $copyEmployeeId = null;

    public array $copyTargetDays = [];

    // Estado del modal de asignación masiva
    public bool $showBulkAssignModal = false;

    public array $bulkForm = [
        'schedule_id' => null,
        'start_time' => null,
        'end_time' => null,
        'lunch_start_time' => null,
        'break_start_time' => null,
    ];

    public function mount(WeeklySchedule $week, Team $team): void
    {
        $user = Auth::user();
        $scopeService = app(WfmOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id, 'schedules.view_all');

        if (! $context->allowsAll()) {
            $visibleEmployeeIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, 'schedules.view_all');
            $memberAllowed = $team->members()
                ->where('is_active', true)
                ->whereIn('employee_id', $visibleEmployeeIds === [] ? [0] : $visibleEmployeeIds)
                ->exists();

            abort_unless($memberAllowed, 403);
        }

        $this->week = $week;
        $this->team = $team;

        // Pre-cargar valores para la asignación masiva desde la asignación de equipo (Lunes como base)
        $teamAssignment = WeeklyTeamAssignment::where([
            'weekly_schedule_id' => $this->week->id,
            'team_id' => $this->team->id,
            'day_of_week' => 1,
        ])->first();

        if ($teamAssignment) {
            $this->bulkForm = [
                'schedule_id' => $teamAssignment->schedule_id,
                'start_time' => $this->formatTime($teamAssignment->start_time),
                'end_time' => $this->formatTime($teamAssignment->end_time),
                'lunch_start_time' => $this->formatTime($teamAssignment->lunch_start_time),
                'break_start_time' => $this->formatTime($teamAssignment->break_start_time),
            ];
        }
    }

    /**
     * Formatea un tiempo (Carbon o string) a H:i.
     */
    public function formatTime($value): ?string
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('H:i');
        }

        if (is_string($value)) {
            return substr($value, 0, 5);
        }

        return null;
    }

    public function openEmployee(int $employeeId): void
    {
        $this->dispatch('workspace-open-employee', teamId: $this->team->id, employeeId: $employeeId);
    }

    public function editAssignment(int $assignmentId): void
    {
        $assignment = WeeklyScheduleAssignment::with('schedule')->findOrFail($assignmentId);
        $this->selectedAssignmentId = $assignmentId;
        $this->selectedDayOfWeek = $assignment->day_of_week;
        $this->editForm = [
            'schedule_id' => $assignment->schedule_id,
            'start_time' => $this->formatTime($assignment->start_time) ?? ($assignment->schedule ? $this->formatTime($assignment->schedule->start_time) : null),
            'end_time' => $this->formatTime($assignment->end_time) ?? ($assignment->schedule ? $this->formatTime($assignment->schedule->end_time) : null),
            'lunch_start_time' => $this->formatTime($assignment->lunch_start_time),
            'break_start_time' => $this->formatTime($assignment->break_start_time),
        ];
        $this->showEditModal = true;
    }

    /**
     * Hook reactivo para actualizar entrada/salida al cambiar el turno.
     */
    public function updatedEditFormScheduleId($value): void
    {
        if ($value) {
            $schedule = Schedule::find($value);
            if ($schedule) {
                $this->editForm['start_time'] = $this->formatTime($schedule->start_time);
                $this->editForm['end_time'] = $this->formatTime($schedule->end_time);
            }
        }
    }

    public function saveAssignment(UpdateEmployeeDayAssignmentAction $action): void
    {
        $this->authorize('update', WeeklySchedule::class);

        if (! $this->selectedAssignmentId) {
            return;
        }

        $action->execute($this->selectedAssignmentId, $this->editForm);

        $this->showEditModal = false;
        \Flux::toast('Asignación individual actualizada.');
    }

    /**
     * Hook reactivo para actualizar entrada/salida al cambiar el turno en asignación masiva.
     */
    public function updatedBulkFormScheduleId($value): void
    {
        if ($value) {
            $schedule = Schedule::find($value);
            if ($schedule) {
                $this->bulkForm['start_time'] = $this->formatTime($schedule->start_time);
                $this->bulkForm['end_time'] = $this->formatTime($schedule->end_time);
            }
        }
    }

    public function copyDaySetup(int $employeeId, int $dayOfWeek): void
    {
        $this->copyEmployeeId = $employeeId;
        $this->copySourceDay = $dayOfWeek;
        $this->copyTargetDays = [];
        $this->showCopyModal = true;
    }

    public function copyDayExecute(UpdateEmployeeDayAssignmentAction $action): void
    {
        $this->authorize('update', WeeklySchedule::class);

        if (! $this->copyEmployeeId || ! $this->copySourceDay || empty($this->copyTargetDays)) {
            \Flux::toast('Seleccione al menos un día destino.', variant: 'danger');

            return;
        }

        $sourceAssignment = WeeklyScheduleAssignment::where('weekly_schedule_id', $this->week->id)
            ->where('employee_id', $this->copyEmployeeId)
            ->where('day_of_week', $this->copySourceDay)
            ->with('schedule')
            ->first();

        if (! $sourceAssignment) {
            \Flux::toast('El día origen no tiene asignación.', variant: 'danger');

            return;
        }

        $formData = [
            'schedule_id' => $sourceAssignment->schedule_id,
            'start_time' => $this->formatTime($sourceAssignment->start_time) ?? $this->formatTime($sourceAssignment->schedule?->start_time),
            'end_time' => $this->formatTime($sourceAssignment->end_time) ?? $this->formatTime($sourceAssignment->schedule?->end_time),
            'lunch_start_time' => $this->formatTime($sourceAssignment->lunch_start_time),
            'break_start_time' => $this->formatTime($sourceAssignment->break_start_time),
        ];

        $copied = 0;
        foreach ($this->copyTargetDays as $dayNum) {
            if ((int) $dayNum === $this->copySourceDay) {
                continue;
            }

            $targetAssignment = WeeklyScheduleAssignment::where('weekly_schedule_id', $this->week->id)
                ->where('employee_id', $this->copyEmployeeId)
                ->where('day_of_week', (int) $dayNum)
                ->first();

            if ($targetAssignment) {
                $action->execute((int) $targetAssignment->id, $formData);
                $copied++;
            }
        }

        $this->showCopyModal = false;
        $this->reset(['copyEmployeeId', 'copySourceDay', 'copyTargetDays']);
        \Flux::toast("Asignación copiada a {$copied} día(s).");

        $this->dispatch('$refresh');
    }

    public function bulkAssign(AssignTeamWeeklyScheduleAction $action): void
    {
        $this->authorize('update', WeeklySchedule::class);

        if (! $this->bulkForm['schedule_id']) {
            \Flux::toast('Debe seleccionar un turno.', variant: 'danger');

            return;
        }

        $action->execute(
            $this->week->id,
            $this->team->id,
            (int) $this->bulkForm['schedule_id'],
            $this->bulkForm['lunch_start_time'],
            $this->bulkForm['break_start_time'],
            $this->bulkForm['start_time'],
            $this->bulkForm['end_time']
        );

        $this->showBulkAssignModal = false;
        \Flux::toast('Asignación masiva completada.');
    }

    public function render()
    {
        // Obtener empleados del equipo con su posición cargada
        $employees = $this->team->users()->with('position')->orderBy('employees.first_name')->paginate(20);

        // Obtener todas las asignaciones de la semana para estos empleados
        $assignments = WeeklyScheduleAssignment::where('weekly_schedule_id', $this->week->id)
            ->whereIn('employee_id', $employees->pluck('id'))
            ->with('schedule')
            ->get()
            ->groupBy('employee_id');

        // Obtener excepciones para el rango de la semana
        $exceptions = ScheduleException::whereIn('employee_id', $employees->pluck('id'))
            ->where(function ($query) {
                $query->whereBetween('start_at', [$this->week->week_start_date, $this->week->week_end_date])
                    ->orWhereBetween('end_at', [$this->week->week_start_date, $this->week->week_end_date])
                    ->orWhere(function ($q) {
                        $q->where('start_at', '<=', $this->week->week_start_date)
                            ->where('end_at', '>=', $this->week->week_end_date);
                    });
            })
            ->with('reason')
            ->get()
            ->groupBy('employee_id');

        return view('wfm::livewire.team-weekly-planning', [
            'employees' => $employees,
            'assignmentsByEmployee' => $assignments,
            'exceptionsByEmployee' => $exceptions,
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
