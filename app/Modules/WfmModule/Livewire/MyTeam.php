<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\DeleteScheduleExceptionAction;
use App\Modules\WfmModule\Actions\SaveScheduleExceptionAction;
use App\Modules\WfmModule\Exports\TeamIncidentsExport;
use App\Modules\WfmModule\Exports\TeamScheduleExport;
use App\Modules\WfmModule\Livewire\Forms\IncidentForm;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Contracts\Telemetry\TelemetryRealtimeRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class MyTeam extends Component
{
    use WithPagination;

    public string $date = '';

    public string $weekStart = '';

    public string $weekEnd = '';

    public $selectedTeam = null;

    public bool $showIncidentModal = false;

    public IncidentForm $incidentForm;

    public string $search = '';

    public string $stateFilter = '';

    public string $situationFilter = '';

    public string $sortDir = 'asc';

    public $detailMemberId = null;

    public array $statesByEmployee = [];

    public array $coverage = [];

    public array $memberDetail = [];

    public function mount(): void
    {
        $this->date = Carbon::now()->format('Y-m-d');
        $this->weekStart = Carbon::now()->startOfWeek()->toDateString();
        $this->weekEnd = Carbon::now()->endOfWeek()->toDateString();

        $employee = Auth::user()->employee;
        if (! $employee) {
            abort(403, 'No tienes un perfil de empleado asociado.');
        }

        $isPowerUser = Auth::user()->hasAnyRole(['admin', 'wfm', 'superuser', 'chief']);
        $scopeService = app(WfmOrganizationalScopeService::class);

        if ($this->selectedTeam && ! $isPowerUser) {
            $managedUnitIds = $scopeService->resolveVisibleUnitIds((int) Auth::id(), (int) $employee->id);
            if (! in_array((int) $this->selectedTeam, $managedUnitIds, true)) {
                $this->selectedTeam = null;
            }
        }

        if ($this->selectedTeam === null && ! $isPowerUser) {
            $this->selectedTeam = $scopeService->resolveDefaultUnitId((int) Auth::id(), (int) $employee->id);
        }
    }

    public function updatedDate(): void
    {
        $this->weekStart = Carbon::parse($this->date)->startOfWeek()->toDateString();
        $this->weekEnd = Carbon::parse($this->date)->endOfWeek()->toDateString();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'stateFilter', 'situationFilter']);
    }

    public function showMember(int $memberId): void
    {
        $this->detailMemberId = $memberId;
        $this->dispatch('modal-show', name: 'member-details');
    }

    public function closeMember(): void
    {
        $this->detailMemberId = null;
        $this->dispatch('modal-close', name: 'member-details');
    }

    public function openIncidentModal($employeeId, $date): void
    {
        $this->incidentForm->resetForCreate((int) $employeeId, $date);
        $this->showIncidentModal = true;
        $this->dispatch('modal-show', name: 'incident-modal');
    }

    public function editIncident(int $id): void
    {
        $exception = ScheduleException::findOrFail($id);

        $this->incidentForm->fillForEdit(
            id: $exception->id,
            employeeId: $exception->employee_id,
            date: $exception->start_at->format('Y-m-d'),
            reasonId: $exception->absence_reason_code_id,
            startTime: $exception->start_at->format('H:i'),
            endTime: $exception->end_at->format('H:i'),
            isFullDay: (bool) $exception->is_full_day,
            remarks: $exception->remarks,
        );

        $this->showIncidentModal = true;
        $this->dispatch('modal-show', name: 'incident-modal');
    }

    public function saveIncident(SaveScheduleExceptionAction $action): void
    {
        $this->incidentForm->validate();

        $action->execute(
            employeeId: $this->incidentForm->employee_id,
            date: $this->incidentForm->date,
            reasonId: $this->incidentForm->reason_id,
            isFullDay: $this->incidentForm->is_full_day,
            startTime: $this->incidentForm->start_time,
            endTime: $this->incidentForm->end_time,
            remarks: $this->incidentForm->remarks,
            createdBy: (int) Auth::id(),
            exceptionId: $this->incidentForm->id,
        );

        $this->showIncidentModal = false;
        $this->dispatch('modal-close', name: 'incident-modal');

        \Flux::toast(
            $this->incidentForm->id
                ? __('Incidente actualizado correctamente.')
                : __('Incidente registrado correctamente.')
        );
    }

    public function deleteIncident(DeleteScheduleExceptionAction $action, ?int $id = null): void
    {
        $id = $id ?: $this->incidentForm->id;

        if ($id) {
            $action->execute($id);
            $this->showIncidentModal = false;
            $this->dispatch('modal-close', name: 'incident-modal');
            \Flux::toast(__('Incidente eliminado correctamente.'), variant: 'warning');
        }
    }

    public function exportSchedule(TeamScheduleExport $export): Response
    {
        $weekStart = Carbon::parse($this->weekStart);
        $weekEnd = Carbon::parse($this->weekEnd);
        $unitEmployeeIds = $this->selectedTeam
            ? app(WfmOrganizationalScopeService::class)->resolveUnitEmployeeIds((int) $this->selectedTeam, true)
            : null;
        $members = Employee::query()->active()
            ->when($unitEmployeeIds !== null, fn ($q) => $q->whereIn('id', $unitEmployeeIds))
            ->orderBy('first_name')
            ->get();

        $weeklySchedule = WeeklySchedule::where('week_start_date', $this->weekStart)->first();

        $assignments = collect();
        if ($weeklySchedule) {
            $assignments = WeeklyScheduleAssignment::with(['schedule'])
                ->whereIn('employee_id', $members->pluck('id'))
                ->where('weekly_schedule_id', $weeklySchedule->id)
                ->get()
                ->groupBy('employee_id');
        }

        return $export->toXls($members, $assignments, $weekStart, $weekEnd);
    }

    public function exportIncidents(TeamIncidentsExport $export): Response
    {
        $weekStart = Carbon::parse($this->weekStart);
        $weekEnd = Carbon::parse($this->weekEnd);
        $unitEmployeeIds = $this->selectedTeam
            ? app(WfmOrganizationalScopeService::class)->resolveUnitEmployeeIds((int) $this->selectedTeam, true)
            : null;
        $memberIds = Employee::query()->active()
            ->when($unitEmployeeIds !== null, fn ($q) => $q->whereIn('id', $unitEmployeeIds))
            ->pluck('id')
            ->toArray();

        $exceptions = ScheduleException::with(['employee', 'reason'])
            ->whereIn('employee_id', $memberIds)
            ->where(fn ($q) => $q
                ->whereBetween('start_at', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
                ->orWhereBetween('end_at', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
            )
            ->orderBy('start_at')
            ->get()
            ->groupBy('employee_id');

        $unitName = $this->selectedTeam
            ? (app(OrganizationalUnitLookupInterface::class)->findById((int) $this->selectedTeam)?->name ?? 'Mi Equipo')
            : 'Mi Equipo';
        $periodLabel = $weekStart->format('d/m').' – '.$weekEnd->format('d/m/Y');

        return $export->toXls($exceptions, $unitName, $periodLabel);
    }

    public function render()
    {
        $weekStart = Carbon::parse($this->weekStart);
        $weekEnd = Carbon::parse($this->weekEnd);
        $employee = Auth::user()->employee;
        $user = Auth::user();
        $isPowerUser = $user->hasAnyRole(['admin', 'wfm', 'superuser', 'chief']);
        $scopeService = app(WfmOrganizationalScopeService::class);
        $globalPerm = $isPowerUser ? 'schedules.view_all' : null;

        $visibleUnits = $scopeService->resolveVisibleUnits((int) $user->id, $employee?->id, $globalPerm);
        $availableTeams = collect($visibleUnits)->map(static fn ($unit): object => (object) [
            'id' => $unit->id,
            'name' => "{$unit->code} · {$unit->name}",
            'supervisor' => null,
        ]);

        $visibleEmployeeIds = $isPowerUser
            ? []
            : $scopeService->resolveVisibleEmployeeIds((int) $user->id, $employee?->id);

        $query = Employee::query()->active();

        if ($this->selectedTeam) {
            $unitMemberIds = $scopeService->resolveUnitEmployeeIds((int) $this->selectedTeam, true);
            $visibleUnitIds = array_map(static fn ($u): int => $u->id, $visibleUnits);

            if ($isPowerUser || in_array((int) $this->selectedTeam, $visibleUnitIds, true)) {
                $query->whereIn('id', $unitMemberIds);
            } else {
                $query->whereIn('id', array_intersect($unitMemberIds, $visibleEmployeeIds));
            }
        } elseif (! $isPowerUser) {
            $query->whereIn('id', $visibleEmployeeIds);
        }

        $members = $query->with(['position', 'team.supervisor'])
            ->when(filled($this->search), function ($q) {
                $term = '%'.strtolower(trim($this->search)).'%';
                $q->where(fn ($sq) => $sq
                    ->whereRaw('LOWER(first_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$term])
                    ->orWhereRaw('CAST(employee_number AS TEXT) LIKE ?', [$term]));
            })
            ->orderBy('first_name', $this->sortDir === 'desc' ? 'desc' : 'asc')
            ->get();
        $memberIds = $members->pluck('id')->toArray();

        $weeklySchedule = WeeklySchedule::where('week_start_date', $this->weekStart)->first();

        $assignments = collect();
        if ($weeklySchedule) {
            $assignments = WeeklyScheduleAssignment::with(['schedule'])
                ->whereIn('employee_id', $memberIds)
                ->where('weekly_schedule_id', $weeklySchedule->id)
                ->get()
                ->groupBy('employee_id');
        }

        $exceptions = ScheduleException::with(['reason'])
            ->whereIn('employee_id', $memberIds)
            ->where(fn ($q) => $q
                ->whereBetween('start_at', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
                ->orWhereBetween('end_at', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
                ->orWhere(fn ($sub) => $sub->where('start_at', '<=', $weekStart)->where('end_at', '>=', $weekEnd))
            )
            ->get()
            ->groupBy('employee_id');

        $pendingRequests = LeaveRequest::whereIn('employee_id', $memberIds)
            ->where('status', 'pending')
            ->where(fn ($q) => $q
                ->whereBetween('start_time', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
                ->orWhereBetween('end_time', [$weekStart->startOfDay(), $weekEnd->endOfDay()])
            )
            ->get()
            ->groupBy('employee_id');

        // requester_id/recipient_id almacenan users.id; memberIds son employees.id.
        $memberUserIds = Employee::whereIn('id', $memberIds)
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->all();

        $recentSwaps = ShiftSwapRequest::with(['requester.employee', 'recipient.employee'])
            ->where(fn ($q) => $q->whereIn('requester_id', $memberUserIds)->orWhereIn('recipient_id', $memberUserIds))
            ->latest('start_date')
            ->take(5)
            ->get();

        $upcomingExceptions = LeaveRequest::with(['employee'])
            ->whereIn('employee_id', $memberIds)
            ->where('start_time', '>=', Carbon::now()->startOfDay())
            ->orderBy('start_time')
            ->take(5)
            ->get();

        $this->statesByEmployee = [];
        if (! empty($memberIds)) {
            $states = app(TelemetryRealtimeRepositoryInterface::class)->getRealtimeStates($memberIds);
            foreach ($states as $state) {
                $current = strtoupper($state->current_state ?? 'OFFLINE');
                $this->statesByEmployee[$state->employee_id] = [
                    'state' => $current,
                    'reason' => $state->reason_code ?? null,
                    'connected' => ! in_array($current, ['LOGOUT', 'OFFLINE', 'UNKNOWN'], true),
                ];
            }
        }

        $this->buildCoverage($assignments);

        $this->memberDetail = [];
        if ($this->detailMemberId && in_array($this->detailMemberId, $memberIds, true)) {
            $this->memberDetail = $this->buildMemberDetail((int) $this->detailMemberId, $members, $assignments, $exceptions, $pendingRequests);
        }

        return view('wfm::livewire.my-team', [
            'members' => $members,
            'assignments' => $assignments,
            'exceptions' => $exceptions,
            'pendingRequests' => $pendingRequests,
            'days' => $this->getWeekDays(),
            'weeklySchedule' => $weeklySchedule,
            'teams' => $availableTeams,
            'reasons' => AbsenceReasonCode::all(),
            'recentSwaps' => $recentSwaps,
            'upcomingExceptions' => $upcomingExceptions,
        ]);
    }

    private function buildCoverage($assignments): void
    {
        $hours = range(6, 22);
        $counts = array_fill_keys($hours, 0);

        $todayDow = Carbon::parse($this->date)->dayOfWeekIso;

        foreach ($assignments->flatten() as $assignment) {
            if ((int) $assignment->day_of_week !== $todayDow) {
                continue;
            }

            try {
                $startMin = Carbon::parse($assignment->start_time)->hour * 60 + Carbon::parse($assignment->start_time)->minute;
                $endMin = Carbon::parse($assignment->end_time)->hour * 60 + Carbon::parse($assignment->end_time)->minute;
                if ($endMin <= $startMin) {
                    $endMin += 24 * 60;
                }

                foreach ($hours as $hour) {
                    if ($startMin < ($hour + 1) * 60 && $endMin > $hour * 60) {
                        $counts[$hour]++;
                    }
                }
            } catch (\Throwable $th) {
            }
        }

        $this->coverage = [
            'hours' => $counts,
            'peak' => max($counts),
            'empty_hours' => array_keys(array_filter($counts, fn ($c) => $c === 0)),
        ];
    }

    private function buildMemberDetail(int $memberId, $members, $assignments, $exceptions, $pendingRequests): array
    {
        $member = $members->firstWhere('id', $memberId);

        if (! $member) {
            return [];
        }

        $todayDow = Carbon::parse($this->date)->dayOfWeekIso;

        $leaves = LeaveRequest::where('employee_id', $memberId)
            ->orderBy('start_time', 'desc')
            ->take(10)
            ->get();

        $swaps = collect();
        if ($member->user_id) {
            $swaps = ShiftSwapRequest::with(['requester.employee', 'recipient.employee'])
                ->where(fn ($q) => $q->where('requester_id', $member->user_id)->orWhere('recipient_id', $member->user_id))
                ->orderBy('start_date', 'desc')
                ->take(5)
                ->get();
        }

        return [
            'member' => $member,
            'todayAssignment' => $assignments->get($memberId)?->firstWhere('day_of_week', $todayDow),
            'exceptions' => $exceptions->get($memberId) ?? collect(),
            'pending' => $pendingRequests[$memberId] ?? collect(),
            'leaves' => $leaves,
            'swaps' => $swaps,
        ];
    }

    protected function getWeekDays(): array
    {
        $days = [];
        $current = Carbon::parse($this->weekStart);
        for ($i = 0; $i < 7; $i++) {
            $days[] = $current->copy();
            $current = $current->addDay();
        }

        return $days;
    }
}
