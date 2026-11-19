<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\WfmModule\Actions\ApproveLeaveRequestAction;
use App\Modules\WfmModule\Actions\CreateLeaveRequestAction;
use App\Modules\WfmModule\Actions\GenerateFormPdfAction;
use App\Modules\WfmModule\Actions\RejectLeaveRequestAction;
use App\Modules\WfmModule\DTOs\AbsenceReportDTO;
use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\Enums\AbsenceReasonType;
use App\Modules\WfmModule\Livewire\Forms\LeaveRequestForm;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class LeaveManagement extends Component
{
    use WithPagination;

    public string $tab = 'mine';

    public string $search = '';

    public string $statusFilter = '';

    public string $typeFilter = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $sortField = 'start_time';

    public string $sortDir = 'desc';

    public LeaveRequestForm $form;

    public int $availableMinutes = 0;

    public int $usedMinutes = 0;

    public $selectedLeave = null;

    public $decisionLeaveId = null;

    public string $decisionKind = '';

    public string $decisionComment = '';

    public function mount(): void
    {
        $this->form->type = 'cuatrimestral';
        $this->form->date = now()->format('Y-m-d');
        $this->calculateBalance();
    }

    public function updated($name): void
    {
        if (in_array($name, ['search', 'statusFilter', 'typeFilter', 'fromDate', 'toDate', 'sortField', 'sortDir', 'tab'], true)) {
            $this->resetPage();
        }
    }

    public function updatedFormType(): void
    {
        $this->calculateBalance();
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, $this->allowedTabs(), true)) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'typeFilter', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    // ── Alcance ──────────────────────────────────────────────

    public function allowedTabs(): array
    {
        $tabs = ['mine'];

        if ($this->canManage()) {
            $tabs[] = 'pending';
            $tabs[] = 'all';
        }

        return $tabs;
    }

    public function canManage(): bool
    {
        $manager = Auth::user()->employee;

        if (! $manager) {
            return false;
        }

        return $manager->hasCoordinatorRights()
            || filled($manager->getAllSubordinateIds())
            || filled($manager->getManagedTeamIds());
    }

    private function applyManageScope(Builder $query, $manager): Builder
    {
        $subordinateIds = $manager->getAllSubordinateIds();
        $managedTeamIds = $manager->getManagedTeamIds();

        return $query->where(function ($q) use ($manager, $subordinateIds, $managedTeamIds) {
            if ($manager->hasCoordinatorRights()) {
                $q->whereIn('employee_id', $subordinateIds)
                    ->orWhereHas('employee', fn ($sq) => $sq->whereIn('team_id', $managedTeamIds));
            } else {
                $q->whereIn('employee_id', $subordinateIds);
            }
        });
    }

    private function baseQuery(): Builder
    {
        $employee = Auth::user()->employee;
        $query = LeaveRequest::query()->with(['employee', 'employee.team', 'approvals', 'approvals.approver']);

        if (! $employee) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->tab === 'pending') {
            $manager = $employee;
            if (! $this->canManage()) {
                return $query->whereRaw('1 = 0');
            }

            return $this->applyManageScope($query->where('status', 'pending'), $manager);
        }

        if ($this->tab === 'all') {
            if (! $this->canManage()) {
                return $query->where('employee_id', $employee->id);
            }

            $manager = $employee;

            return $query->where(function ($q) use ($employee, $manager) {
                $q->where('employee_id', $employee->id);
                $this->applyManageScope($q, $manager);
            });
        }

        return $query->where('employee_id', $employee->id);
    }

    private function applyFilters(Builder $query, bool $withStatus = true): Builder
    {
        if (filled($this->search)) {
            $term = '%'.strtolower(trim($this->search)).'%';
            $query->where(function ($q) use ($term) {
                if (is_numeric(trim($this->search))) {
                    $q->where('id', (int) trim($this->search));
                }
                $q->orWhereHas('employee', fn ($sq) => $sq
                    ->whereRaw('LOWER(first_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$term]));
            });
        }

        if ($withStatus && filled($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        if (filled($this->typeFilter)) {
            $query->where('type', $this->typeFilter);
        }

        if (filled($this->fromDate)) {
            $query->whereDate('start_time', '>=', $this->fromDate);
        }

        if (filled($this->toDate)) {
            $query->whereDate('start_time', '<=', $this->toDate);
        }

        $field = in_array($this->sortField, ['start_time', 'created_at', 'minutes'], true) ? $this->sortField : 'start_time';
        $dir = $this->sortDir === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($field, $dir);
    }

    private function kpiCounts(): array
    {
        $base = $this->applyFilters($this->baseQuery(), false)->reorder();
        $statuses = (clone $base)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'total' => (clone $base)->count(),
            'pending' => (int) ($statuses['pending'] ?? 0),
            'approved' => (int) ($statuses['approved'] ?? 0),
            'rejected' => (int) ($statuses['rejected'] ?? 0),
            'cancelled' => (int) ($statuses['cancelled'] ?? 0),
        ];
    }

    // ── Detalle / PDF / Cancelación ──────────────────────────

    public function showDetails($leaveId)
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            return;
        }

        $query = LeaveRequest::with(['employee', 'employee.team', 'approvals', 'approvals.approver'])
            ->where('id', $leaveId)
            ->where(function ($q) use ($employee) {
                $q->where('employee_id', $employee->id);
                if ($this->canManage()) {
                    $this->applyManageScope($q, $employee);
                }
            });

        $this->selectedLeave = $query->firstOrFail();
        $this->dispatch('modal-show', name: 'leave-details');
    }

    public function downloadPdf(int $leaveId, GenerateFormPdfAction $action)
    {
        $leave = LeaveRequest::with('employee')->findOrFail($leaveId);

        $employee = $leave->employee;

        $report = new AbsenceReportDTO(
            employee_number: $employee?->employee_number ?? '__________',
            employee_name: $employee?->full_name ?? '',
            absence_start_date: Carbon::parse($leave->start_time),
            absence_total_days: max(1, (int) ceil($leave->minutes / 480)),
            employee_position: $employee?->position?->name ?? '__________',
            cip_number: $employee?->metadata['cip'] ?? '',
            base_salary: (float) ($employee?->salary ?? 0),
            salary_supplement: 0.0,
            is_justified: $leave->status === 'approved',
            reason_type: match ($leave->type) {
                'enfermedad' => AbsenceReasonType::CommonIllness,
                'compensatorio' => AbsenceReasonType::CommonIllness,
                'duelo' => AbsenceReasonType::Bereavement,
                'nacimiento' => AbsenceReasonType::ChildBirth,
                default => AbsenceReasonType::Other,
            },
            medical_certificate_attached: $leave->type === 'enfermedad',
            has_witnesses: false,
            observations: $leave->reason ?? '',
            department_head_name: $employee?->manager?->full_name ?? '____________________',
            executive_unit: $employee?->team?->name ?? '____________________',
            discount_code: null,
            discount_description: null,
            discount_amount: null,
            discount_balance: null,
            accountant_name: '____________________',
            discount_biweekly_authorized: false,
        );

        return $action->execute(
            data: ['report' => $report],
            view: 'pdf::forms.leave-request',
            title: 'Reporte de Inasistencia - '.$report->employee_number,
        );
    }

    public function cancelLeave($leaveId)
    {
        $employee = Auth::user()->employee;
        $leave = LeaveRequest::where('id', $leaveId)
            ->where('employee_id', $employee->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $leave->update(['status' => 'cancelled']);
        session()->flash('status', 'Solicitud de permiso cancelada.');
    }

    // ── Aprobación / Rechazo (mismo alcance que ManagerApprovals) ──

    public function openDecision($leaveId, string $kind)
    {
        if (! in_array($kind, ['approve', 'reject'], true)) {
            return;
        }

        $this->decisionLeaveId = $leaveId;
        $this->decisionKind = $kind;
        $this->decisionComment = '';
        $this->dispatch('modal-show', name: 'leave-decision');
    }

    public function confirmDecision(ApproveLeaveRequestAction $approveAction, RejectLeaveRequestAction $rejectAction)
    {
        $manager = Auth::user()->employee;
        if (! $manager || ! $this->decisionLeaveId) {
            return;
        }

        $this->validate([
            'decisionComment' => $this->decisionKind === 'reject' ? 'required|string|min:5' : 'nullable|string',
        ], [], ['decisionComment' => 'motivo']);

        $leave = LeaveRequest::where('id', $this->decisionLeaveId)
            ->where('status', 'pending')
            ->firstOrFail();

        if ((int) $leave->employee_id === (int) $manager->id) {
            $this->addError('decisionComment', 'No puedes resolver tus propias solicitudes.');

            return;
        }

        $this->applyManageScope(LeaveRequest::where('id', $leave->id)->where('status', 'pending'), $manager)->firstOrFail();

        if ($this->decisionKind === 'reject') {
            $rejectAction->execute((int) $leave->id, (int) $manager->user_id, (int) auth()->id(), $this->decisionComment);
            \Flux::toast('Permiso rechazado.');
        } else {
            $approveAction->execute((int) $leave->id, (int) $manager->user_id, (int) auth()->id(), $this->decisionComment ?: 'Aprobado por Jefe Inmediato');
            \Flux::toast('Permiso aprobado correctamente.', variant: 'success');
        }

        $this->decisionLeaveId = null;
        $this->decisionKind = '';
        $this->decisionComment = '';
        $this->dispatch('modal-close', name: 'leave-decision');
    }

    // ── Creación (mismo flujo que RequestLeave) ───────────────

    public function openCreate()
    {
        $this->form->reset();
        $this->form->type = 'cuatrimestral';
        $this->form->date = now()->format('Y-m-d');
        $this->calculateBalance();
        $this->dispatch('modal-show', name: 'leave-create');
    }

    public function calculateBalance()
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            return;
        }

        if ($this->form->type === 'cuatrimestral') {
            $period = $this->getCuatrimestrePeriod();

            $this->usedMinutes = LeaveRequest::where('employee_id', $employee->id)
                ->where('type', 'cuatrimestral')
                ->whereIn('status', ['pending', 'approved'])
                ->whereBetween('start_time', [$period['start'], $period['end']])
                ->sum('minutes');

            $this->availableMinutes = max(0, 480 - $this->usedMinutes);
        } else {
            $this->availableMinutes = 9999;
            $this->usedMinutes = 0;
        }
    }

    public function remainingAfterRequest(): int
    {
        if ($this->form->type !== 'cuatrimestral') {
            return 9999;
        }

        $requested = $this->computeRequestedMinutes();
        if ($requested === null) {
            return $this->availableMinutes;
        }

        return $this->availableMinutes - $requested;
    }

    private function computeRequestedMinutes(): ?int
    {
        if (! $this->form->date) {
            return null;
        }

        if ($this->form->isFullDay) {
            $assignment = $this->getAssignment($this->form->date);
            if (! $assignment) {
                return null;
            }

            return (int) Carbon::parse($assignment->start_time)
                ->diffInMinutes(Carbon::parse($assignment->end_time));
        }

        if (! $this->form->startTime || ! $this->form->endTime) {
            return null;
        }

        return (int) Carbon::parse($this->form->date.' '.$this->form->startTime)
            ->diffInMinutes(Carbon::parse($this->form->date.' '.$this->form->endTime));
    }

    public function submitCreate(CreateLeaveRequestAction $action)
    {
        $this->form->validate();

        $employee = Auth::user()->employee;
        if (! $employee) {
            return;
        }

        $start = Carbon::parse($this->form->date.' '.($this->form->isFullDay ? '00:00' : $this->form->startTime));
        $end = Carbon::parse($this->form->date.' '.($this->form->isFullDay ? '23:59' : $this->form->endTime));

        if ($this->form->isFullDay) {
            $assignment = $this->getAssignment($this->form->date);
            if (! $assignment) {
                $this->addError('form.date', 'No tienes un turno asignado para este día.');

                return;
            }
            $start = Carbon::parse($this->form->date.' '.$assignment->start_time->format('H:i:s'));
            $end = Carbon::parse($this->form->date.' '.$assignment->end_time->format('H:i:s'));
        }

        $requestedMinutes = (int) $start->diffInMinutes($end);

        if ($this->form->type === 'cuatrimestral' && $requestedMinutes > $this->availableMinutes) {
            $hours = round($this->availableMinutes / 60, 1);
            $this->addError('general', "No tienes suficiente saldo cuatrimestral. Saldo restante: {$hours} horas.");

            return;
        }

        if ($requestedMinutes <= 0) {
            $this->addError('form.endTime', 'La hora de fin debe ser posterior a la de inicio.');

            return;
        }

        $overlapping = LeaveRequest::where('employee_id', $employee->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_time', [$start, $end])
                    ->orWhereBetween('end_time', [$start, $end])
                    ->orWhere(function ($q) use ($start, $end) {
                        $q->where('start_time', '<=', $start)
                            ->where('end_time', '>=', $end);
                    });
            })
            ->exists();

        if ($overlapping) {
            $this->addError('form.date', 'Ya existe una solicitud de permiso que se solapa con el horario seleccionado.');

            return;
        }

        $dto = new CreateLeaveRequestDTO(
            employeeId: (int) $employee->id,
            type: $this->form->type,
            startTime: $start,
            endTime: $end,
            minutes: $requestedMinutes,
            reason: $this->form->reason
        );

        $action->execute($dto, (int) auth()->id());

        $this->dispatch('modal-close', name: 'leave-create');
        \Flux::toast('Solicitud de permiso enviada a tu jefe inmediato.', variant: 'success');

        $this->tab = 'mine';
        $this->resetPage();
    }

    private function getCuatrimestrePeriod(): array
    {
        $month = (int) now()->month;
        $quadStartMonth = (int) (floor(($month - 1) / 4) * 4 + 1);
        $start = now()->startOfYear()->addMonths($quadStartMonth - 1);
        $end = $start->copy()->addMonths(4)->subDay()->endOfDay();

        return ['start' => $start, 'end' => $end];
    }

    protected function getAssignment($dateString)
    {
        $employee = Auth::user()->employee;
        $date = Carbon::parse($dateString);

        $week = WeeklySchedule::whereDate('week_start_date', '<=', $date->toDateString())
            ->whereDate('week_end_date', '>=', $date->toDateString())
            ->first();

        if (! $week) {
            return null;
        }

        return WeeklyScheduleAssignment::where('weekly_schedule_id', $week->id)
            ->where('employee_id', $employee->id)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->first();
    }

    public function render()
    {
        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'mine';
        }

        $leaves = $this->applyFilters($this->baseQuery())->paginate(10);

        return view('wfm::livewire.leave-management', [
            'leaves' => $leaves,
            'kpis' => $this->kpiCounts(),
            'canManage' => $this->canManage(),
            'ownId' => Auth::user()->employee?->id,
        ])->layout('layouts.app', ['title' => 'Gestionar Permisos']);
    }
}
