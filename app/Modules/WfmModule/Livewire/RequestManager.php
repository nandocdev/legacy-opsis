<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\ApproveLeaveRequestAction;
use App\Modules\WfmModule\Actions\RejectLeaveRequestAction;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use App\Modules\WorkflowsModule\Actions\ApproveWorkflowAction;
use App\Modules\WorkflowsModule\Actions\RejectWorkflowAction;
use App\Modules\WorkflowsModule\Models\WorkflowRequest;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class RequestManager extends Component
{
    use WithPagination;

    public string $tab = 'pendientes';

    public string $search = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    public string $teamFilter = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $sortDir = 'desc';

    public array $selectedItem = [];

    public $decisionKind = null;

    public $decisionId = null;

    public string $decisionAction = '';

    public string $decisionComment = '';

    public function mount(): void
    {
        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'pendientes';
        }
    }

    public function updated($name): void
    {
        if (in_array($name, ['search', 'typeFilter', 'statusFilter', 'teamFilter', 'fromDate', 'toDate', 'sortDir', 'tab'], true)) {
            $this->resetPage();
        }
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
        $this->reset(['search', 'typeFilter', 'statusFilter', 'teamFilter', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    // ── Alcance ──────────────────────────────────────────────

    public function allowedTabs(): array
    {
        return ['pendientes', 'solicitudes', 'resumen'];
    }

    public function canReviewLeaves(): bool
    {
        $user = Auth::user();
        $manager = $user?->employee;

        if (! $user || ! $manager) {
            return false;
        }

        $visibleIds = array_diff(
            app(WfmOrganizationalScopeService::class)
                ->resolveVisibleEmployeeIds((int) $user->id, (int) $manager->id, 'reports.requests'),
            [(int) $manager->id]
        );

        return $visibleIds !== []
            || filled(app(EmployeeSupervisorQueryInterface::class)->getSubordinateIds((int) $manager->id))
            || filled(app(OrganizationalUnitResponsibilityQueryInterface::class)->getUnitsByResponsibleEmployee((int) $manager->id));
    }

    public function canSeeGlobal(): bool
    {
        return (bool) Auth::user()?->can('reports.requests');
    }

    private function leaveReviewScope()
    {
        $manager = Auth::user()->employee;
        $query = LeaveRequest::with(['employee', 'employee.team', 'approvals']);

        if (! $manager || ! $this->canReviewLeaves()) {
            return $query->where('employee_id', $manager?->id ?? 0);
        }

        $visibleEmployeeIds = app(WfmOrganizationalScopeService::class)
            ->resolveVisibleEmployeeIds((int) Auth::id(), (int) $manager->id);

        return $query->whereIn('employee_id', $visibleEmployeeIds);
    }

    private function leaveFollowScope()
    {
        $manager = Auth::user()->employee;
        $query = LeaveRequest::with(['employee', 'employee.team', 'approvals']);

        if (! $manager) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->canSeeGlobal()) {
            return $query;
        }

        if ($this->canReviewLeaves()) {
            $visibleEmployeeIds = app(WfmOrganizationalScopeService::class)
                ->resolveVisibleEmployeeIds((int) Auth::id(), (int) $manager->id, 'schedules.approve_requests');

            return $query->whereIn('employee_id', $visibleEmployeeIds);
        }

        return $query->where('employee_id', $manager->id);
    }

    private function swapFollowScope()
    {
        $manager = Auth::user()->employee;
        $query = ShiftSwapRequest::with(['requester.employee.team', 'recipient.employee.team']);

        if (! $manager) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->canSeeGlobal()) {
            return $query;
        }

        $userIds = [$manager->user_id];
        if ($this->canReviewLeaves()) {
            $scopedEmployeeIds = app(WfmOrganizationalScopeService::class)
                ->resolveVisibleEmployeeIds((int) Auth::id(), (int) $manager->id, 'schedules.approve_requests');
            $subordinates = Employee::whereIn('id', $scopedEmployeeIds)->pluck('user_id')->filter()->all();
            $userIds = array_unique(array_merge($userIds, $subordinates));
        }

        return $query->where(fn ($q) => $q->whereIn('requester_id', $userIds)->orWhereIn('recipient_id', $userIds));
    }

    private function workflowTaskScope()
    {
        $userId = Auth::id();
        $query = WorkflowRequest::with(['requester', 'approvals']);

        if (! $userId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->forApprover((int) $userId);
    }

    private function applyCommonFilters($query, string $dateColumn)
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

        if (filled($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        if (filled($this->teamFilter)) {
            $unitEmployeeIds = app(WfmOrganizationalScopeService::class)
                ->resolveUnitEmployeeIds((int) $this->teamFilter, true);
            $query->whereHas('employee', fn ($sq) => $sq->whereIn('id', $unitEmployeeIds));
        }

        if (filled($this->fromDate)) {
            $query->whereDate($dateColumn, '>=', $this->fromDate);
        }

        if (filled($this->toDate)) {
            $query->whereDate($dateColumn, '<=', $this->toDate);
        }

        return $query;
    }

    private function teamsForFilter()
    {
        $user = Auth::user();
        $manager = $user->employee;
        $globalPerm = $this->canSeeGlobal() ? 'schedules.view_all' : null;
        $units = app(WfmOrganizationalScopeService::class)
            ->resolveVisibleUnits((int) $user->id, $manager?->id, $globalPerm);

        return collect($units)->map(static fn ($unit): object => (object) [
            'id' => $unit->id,
            'name' => "{$unit->code} · {$unit->name}",
        ]);
    }

    // ── Bandejas ─────────────────────────────────────────────

    private function pendingItems(): array
    {
        $items = [];

        if ($this->typeFilter === '' || $this->typeFilter === 'leave') {
            $leaves = $this->applyCommonFilters($this->leaveReviewScope()->where('status', 'pending'), 'created_at')
                ->orderBy('created_at', 'desc')
                ->take(50)
                ->get();

            foreach ($leaves as $leave) {
                $items[] = [
                    'kind' => 'leave',
                    'id' => $leave->id,
                    'type' => 'Permiso',
                    'employee' => $leave->employee?->full_name ?? '—',
                    'team' => $leave->employee?->team?->name ?? '—',
                    'detail' => ucfirst((string) $leave->type).' · '.$leave->start_time->format('d M, Y H:i'),
                    'reason' => $leave->reason,
                    'requested_at' => $leave->created_at,
                    'stage' => 'Visto bueno del responsable',
                    'status' => 'pending',
                ];
            }
        }

        if ($this->typeFilter === '' || $this->typeFilter === 'workflow') {
            $workflows = WorkflowRequest::with(['requester', 'approvals'])
                ->forApprover((int) (Auth::id() ?? 0));

            if (filled($this->search)) {
                $term = '%'.strtolower(trim($this->search)).'%';
                $workflows->where(function ($q) use ($term) {
                    if (is_numeric(trim($this->search))) {
                        $q->where('id', (int) trim($this->search));
                    }
                    $q->orWhere('reason', 'LIKE', $term)->orWhere('type', 'LIKE', $term);
                });
            }

            if (filled($this->fromDate)) {
                $workflows->whereDate('created_at', '>=', $this->fromDate);
            }

            if (filled($this->toDate)) {
                $workflows->whereDate('created_at', '<=', $this->toDate);
            }

            foreach ($workflows->orderBy('created_at', 'desc')->take(50)->get() as $workflow) {
                $items[] = [
                    'kind' => 'workflow',
                    'id' => $workflow->id,
                    'type' => ucfirst((string) $workflow->type),
                    'employee' => $workflow->requester?->full_name ?? $workflow->requester?->name ?? '—',
                    'team' => '—',
                    'detail' => Str::limit((string) $workflow->reason, 80),
                    'reason' => $workflow->reason,
                    'requested_at' => $workflow->created_at,
                    'stage' => 'Etapa de aprobación asignada',
                    'status' => $workflow->status,
                ];
            }
        }

        usort($items, fn ($a, $b) => $b['requested_at'] <=> $a['requested_at']);

        return $items;
    }

    private function requestItems(): array
    {
        $items = [];

        if ($this->typeFilter === '' || $this->typeFilter === 'leave') {
            $leaves = $this->applyCommonFilters($this->leaveFollowScope(), 'created_at')
                ->orderBy('created_at', 'desc')
                ->take(100)
                ->get();

            foreach ($leaves as $leave) {
                $items[] = [
                    'kind' => 'leave',
                    'id' => $leave->id,
                    'type' => 'Permiso',
                    'employee' => $leave->employee?->full_name ?? '—',
                    'team' => $leave->employee?->team?->name ?? '—',
                    'detail' => ucfirst((string) $leave->type).' · '.$leave->start_time->format('d M, Y'),
                    'requested_at' => $leave->created_at,
                    'updated_at' => $leave->updated_at,
                    'status' => $leave->status,
                    'route' => 'schedules.leave-management',
                ];
            }
        }

        if ($this->typeFilter === '' || $this->typeFilter === 'swap') {
            $swaps = $this->swapFollowScope();

            if (filled($this->statusFilter)) {
                $swaps->where('status', $this->statusFilter);
            }

            if (filled($this->fromDate)) {
                $swaps->whereDate('created_at', '>=', $this->fromDate);
            }

            if (filled($this->toDate)) {
                $swaps->whereDate('created_at', '<=', $this->toDate);
            }

            foreach ($swaps->orderBy('created_at', 'desc')->take(100)->get() as $swap) {
                $items[] = [
                    'kind' => 'swap',
                    'id' => $swap->id,
                    'type' => 'Intercambio',
                    'employee' => ($swap->requester?->employee?->full_name ?? '—').' ⇄ '.($swap->recipient?->employee?->full_name ?? '—'),
                    'team' => $swap->requester?->employee?->team?->name ?? '—',
                    'detail' => 'Turno del '.$swap->start_date->format('d M, Y'),
                    'requested_at' => $swap->created_at,
                    'updated_at' => $swap->updated_at,
                    'status' => $swap->status,
                    'route' => 'schedules.swap-management',
                ];
            }
        }

        $dir = $this->sortDir === 'asc' ? 1 : -1;
        usort($items, fn ($a, $b) => $dir * ($a['requested_at'] <=> $b['requested_at']));

        return $items;
    }

    private function paginateItems(array $items, int $perPage = 10): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $total = count($items);

        return new LengthAwarePaginator(
            array_slice($items, ($page - 1) * $perPage, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
    }

    // ── Resumen ──────────────────────────────────────────────

    private function summaryStats(): array
    {
        $leaveBase = $this->canSeeGlobal() ? LeaveRequest::query() : $this->leaveFollowScope()->reorder();
        $swapBase = $this->canSeeGlobal() ? ShiftSwapRequest::query() : $this->swapFollowScope()->reorder();

        if (filled($this->fromDate)) {
            $leaveBase->whereDate('created_at', '>=', $this->fromDate);
            $swapBase->whereDate('created_at', '>=', $this->fromDate);
        }

        if (filled($this->toDate)) {
            $leaveBase->whereDate('created_at', '<=', $this->toDate);
            $swapBase->whereDate('created_at', '<=', $this->toDate);
        }

        $leaveByStatus = (clone $leaveBase)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $swapByStatus = (clone $swapBase)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $byType = (clone $leaveBase)->selectRaw('type, COUNT(*) as total')->groupBy('type')->orderByDesc('total')->take(6)->get();

        $byTeam = [];
        if ($this->canSeeGlobal() || $this->canReviewLeaves()) {
            $teamQuery = LeaveRequest::query();
            if (! $this->canSeeGlobal()) {
                $visibleEmployeeIds = app(WfmOrganizationalScopeService::class)
                    ->resolveVisibleEmployeeIds((int) Auth::id(), Auth::user()->employee?->id, 'reports.requests');
                $teamQuery->whereIn('leave_requests.employee_id', $visibleEmployeeIds === [] ? [0] : $visibleEmployeeIds);
            }
            if (filled($this->fromDate)) {
                $teamQuery->whereDate('leave_requests.created_at', '>=', $this->fromDate);
            }
            if (filled($this->toDate)) {
                $teamQuery->whereDate('leave_requests.created_at', '<=', $this->toDate);
            }
            $byTeam = $teamQuery
                ->join('employee_organizational_assignments as eoa', function ($join): void {
                    $join->on('eoa.employee_id', '=', 'leave_requests.employee_id')
                        ->whereNull('eoa.valid_until');
                })
                ->join('organizational_units as ou', 'ou.id', '=', 'eoa.organizational_unit_id')
                ->selectRaw('ou.name as team, COUNT(*) as total')
                ->groupBy('ou.name')
                ->orderByDesc('total')
                ->take(6)
                ->get()
                ->toArray();
        }

        $total = (clone $leaveBase)->count() + (clone $swapBase)->count();
        $resolved = ((int) ($leaveByStatus['approved'] ?? 0)) + ((int) ($leaveByStatus['rejected'] ?? 0))
            + ((int) ($swapByStatus['approved'] ?? 0)) + ((int) ($swapByStatus['rejected'] ?? 0));
        $pending = ((int) ($leaveByStatus['pending'] ?? 0)) + ((int) ($swapByStatus['pending'] ?? 0)) + ((int) ($swapByStatus['accepted'] ?? 0));

        $avgHours = null;
        $resolvedSample = (clone $leaveBase)->whereIn('status', ['approved', 'rejected'])->orderBy('updated_at', 'desc')->take(200)->get(['created_at', 'updated_at']);
        if ($resolvedSample->isNotEmpty()) {
            $avgHours = round($resolvedSample->avg(fn ($r) => $r->created_at->diffInMinutes($r->updated_at)) / 60, 1);
        }

        $now = now();
        $ageBuckets = ['menos_24h' => 0, 'uno_3_dias' => 0, 'mas_3_dias' => 0];
        $pendings = (clone $leaveBase)->where('status', 'pending')->take(200)->get('created_at');
        foreach ($pendings as $pendingItem) {
            $hours = $pendingItem->created_at->diffInHours($now);
            if ($hours < 24) {
                $ageBuckets['menos_24h']++;
            } elseif ($hours <= 72) {
                $ageBuckets['uno_3_dias']++;
            } else {
                $ageBuckets['mas_3_dias']++;
            }
        }

        return compact('total', 'resolved', 'pending', 'leaveByStatus', 'swapByStatus', 'byType', 'byTeam', 'avgHours', 'ageBuckets');
    }

    // ── Detalle ──────────────────────────────────────────────

    public function showDetail(string $kind, int $id): void
    {
        $this->selectedItem = [];

        if ($kind === 'leave') {
            $leave = LeaveRequest::with(['employee', 'employee.team', 'approvals', 'approvals.approver'])->findOrFail($id);
            $this->selectedItem = [
                'kind' => 'leave',
                'id' => $leave->id,
                'title' => 'Permiso '.ucfirst((string) $leave->type).' #'.$leave->id,
                'employee' => $leave->employee?->full_name ?? '—',
                'team' => $leave->employee?->team?->name ?? '—',
                'status' => $leave->status,
                'created_at' => $leave->created_at,
                'period' => $leave->start_time->format('d M, Y H:i').' – '.$leave->end_time->format('d M, Y H:i'),
                'reason' => $leave->reason,
                'timeline' => collect([[
                    'label' => 'Solicitud creada',
                    'at' => $leave->created_at,
                    'by' => $leave->employee?->full_name ?? '—',
                ]])->concat($leave->approvals->map(fn ($a) => [
                    'label' => $a->status === 'approved' ? 'Aprobada' : 'Rechazada',
                    'at' => $a->created_at,
                    'by' => trim(($a->approver?->first_name ?? '').' '.($a->approver?->last_name ?? '')) ?: 'Responsable',
                    'comment' => $a->comment,
                ]))->toArray(),
            ];
        }

        if ($kind === 'swap') {
            $swap = ShiftSwapRequest::with(['requester.employee', 'recipient.employee'])->findOrFail($id);
            $reqSnap = $swap->requester_assignment_snapshot ?? [];
            $recSnap = $swap->recipient_assignment_snapshot ?? [];
            $this->selectedItem = [
                'kind' => 'swap',
                'id' => $swap->id,
                'title' => 'Intercambio #'.$swap->id,
                'employee' => ($swap->requester?->employee?->full_name ?? '—').' ⇄ '.($swap->recipient?->employee?->full_name ?? '—'),
                'team' => $swap->requester?->employee?->team?->name ?? '—',
                'status' => $swap->status,
                'created_at' => $swap->created_at,
                'period' => 'Turno del '.$swap->start_date->format('d M, Y'),
                'reason' => $swap->reason,
                'extra' => 'Entrega '.($reqSnap['start_time'] ?? '—').' ⇄ Recibe '.($recSnap['start_time'] ?? '—'),
                'timeline' => [[
                    'label' => 'Solicitud creada',
                    'at' => $swap->created_at,
                    'by' => $swap->requester?->employee?->full_name ?? '—',
                ]],
            ];
        }

        if ($kind === 'workflow') {
            $workflow = WorkflowRequest::with(['requester', 'approvals'])->findOrFail($id);
            $this->selectedItem = [
                'kind' => 'workflow',
                'id' => $workflow->id,
                'title' => ucfirst((string) $workflow->type).' #'.$workflow->id,
                'employee' => $workflow->requester?->full_name ?? $workflow->requester?->name ?? '—',
                'team' => '—',
                'status' => $workflow->status,
                'created_at' => $workflow->created_at,
                'period' => '—',
                'reason' => $workflow->reason,
                'timeline' => collect([[
                    'label' => 'Tarea creada',
                    'at' => $workflow->created_at,
                    'by' => $workflow->requester?->full_name ?? '—',
                ]])->concat($workflow->approvals->map(fn ($a) => [
                    'label' => ucfirst((string) $a->status),
                    'at' => $a->decided_at ?? $a->created_at,
                    'by' => 'Etapa '.($a->step_order ?? '—'),
                    'comment' => $a->comment,
                ]))->toArray(),
            ];
        }

        $this->dispatch('modal-show', name: 'request-details');
    }

    // ── Decisiones (solo Pendientes) ─────────────────────────

    public function openDecision(string $kind, int $id, string $action): void
    {
        if (! in_array($kind, ['leave', 'workflow'], true) || ! in_array($action, ['approve', 'reject'], true)) {
            return;
        }

        $this->decisionKind = $kind;
        $this->decisionId = $id;
        $this->decisionAction = $action;
        $this->decisionComment = '';
        $this->dispatch('modal-show', name: 'request-decision');
    }

    public function openDecisionFromDetail(string $action): void
    {
        $kind = (string) ($this->selectedItem['kind'] ?? '');
        $id = (int) ($this->selectedItem['id'] ?? 0);

        if ($kind === '' || $id === 0) {
            return;
        }

        $this->dispatch('modal-close', name: 'request-details');
        $this->openDecision($kind, $id, $action);
    }

    public function confirmDecision(
        ApproveLeaveRequestAction $approveLeave,
        RejectLeaveRequestAction $rejectLeave,
        ApproveWorkflowAction $approveWorkflow,
        RejectWorkflowAction $rejectWorkflow
    ): void {
        if (! $this->decisionKind || ! $this->decisionId) {
            return;
        }

        $this->validate([
            'decisionComment' => $this->decisionAction === 'reject' ? 'required|string|min:5' : 'nullable|string',
        ], [], ['decisionComment' => 'motivo']);

        $manager = Auth::user()->employee;

        try {
            if ($this->decisionKind === 'leave') {
                if (! $manager) {
                    return;
                }

                $leave = LeaveRequest::where('id', $this->decisionId)->where('status', 'pending')->firstOrFail();

                if ((int) $leave->employee_id === (int) $manager->id) {
                    $this->addError('decisionComment', 'No puedes resolver tus propias solicitudes.');

                    return;
                }

                $allowed = $this->leaveReviewScope()->where('leave_requests.id', $leave->id)->exists();

                if (! $allowed) {
                    $this->addError('decisionComment', 'No tienes permiso para resolver esta solicitud.');

                    return;
                }

                if ($this->decisionAction === 'reject') {
                    $rejectLeave->execute((int) $leave->id, (int) $manager->user_id, (int) auth()->id(), $this->decisionComment);
                    \Flux::toast('Permiso rechazado.');
                } else {
                    $approveLeave->execute((int) $leave->id, (int) $manager->user_id, (int) auth()->id(), $this->decisionComment ?: 'Aprobado por Jefe Inmediato');
                    \Flux::toast('Permiso aprobado correctamente.', variant: 'success');
                }
            } else {
                $workflow = WorkflowRequest::with('approvals')->findOrFail($this->decisionId);

                if (! $manager) {
                    return;
                }

                if ((int) $workflow->requester_id === (int) auth()->id()) {
                    $this->addError('decisionComment', 'No puedes resolver tus propias solicitudes.');

                    return;
                }

                $this->authorize($this->decisionAction === 'reject' ? 'reject' : 'approve', $workflow);

                $actorUserId = (int) Auth::id();
                if ($this->decisionAction === 'reject') {
                    $rejectWorkflow->execute($workflow, $actorUserId, $this->decisionComment);
                    \Flux::toast('Solicitud rechazada.');
                } else {
                    $approveWorkflow->execute($workflow, $actorUserId, $this->decisionComment ?: null);
                    \Flux::toast('Solicitud aprobada correctamente.', variant: 'success');
                }
            }
        } catch (\Throwable $e) {
            report($e);
            \Flux::toast('No se pudo registrar la decisión.', variant: 'danger');
            $this->dispatch('modal-close', name: 'request-decision');

            return;
        }

        $this->decisionKind = null;
        $this->decisionId = null;
        $this->decisionAction = '';
        $this->decisionComment = '';
        $this->dispatch('modal-close', name: 'request-decision');
    }

    public function headerCounts(): array
    {
        $manager = Auth::user()->employee;
        $cutoff = filled($this->fromDate) ? Carbon::parse($this->fromDate)->startOfDay() : now()->subDays(7)->startOfDay();

        $pendingLeaves = $manager ? (clone $this->leaveReviewScope())->where('status', 'pending')->count() : 0;
        $pendingTasks = Auth::id() ? WorkflowRequest::forApprover((int) Auth::id())->count() : 0;
        $resolved = $manager ? (clone $this->leaveFollowScope())->whereIn('status', ['approved', 'rejected'])->where('updated_at', '>=', $cutoff)->count() : 0;
        $following = $manager ? (clone $this->leaveFollowScope())->where('status', 'pending')->count() : 0;

        return [
            'pending' => $pendingLeaves + $pendingTasks,
            'tasks' => $pendingTasks,
            'resolved' => $resolved,
            'following' => $following,
        ];
    }

    public function render()
    {
        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'pendientes';
        }

        $pendientes = $this->tab === 'pendientes' ? $this->paginateItems($this->pendingItems()) : null;
        $solicitudes = $this->tab === 'solicitudes' ? $this->paginateItems($this->requestItems()) : null;
        $summary = $this->tab === 'resumen' ? $this->summaryStats() : null;

        return view('wfm::livewire.request-manager', [
            'pendientes' => $pendientes,
            'solicitudes' => $solicitudes,
            'summary' => $summary,
            'teams' => $this->teamsForFilter(),
            'counts' => $this->headerCounts(),
            'canReview' => $this->canReviewLeaves(),
            'canGlobal' => $this->canSeeGlobal(),
        ])->layout('layouts.app', ['title' => 'Solicitudes y Aprobaciones']);
    }
}
