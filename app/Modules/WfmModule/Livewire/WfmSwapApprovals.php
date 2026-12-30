<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Actions\ApproveShiftSwapAction;
use App\Modules\WfmModule\Actions\RejectShiftSwapAction;
use App\Modules\WfmModule\Actions\RevokeApprovedSwapAction;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Notifications\SwapStatusChangedNotification;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class WfmSwapApprovals extends Component
{
    use WithPagination;

    public string $currentTab = 'pending';

    public string $search = '';

    public string $statusFilter = '';

    public string $teamFilter = '';

    public string $fromDate = '';

    public string $toDate = '';

    public $decisionId = null;

    public string $decisionKind = '';

    public string $decisionComment = '';

    public function updated($name): void
    {
        if (in_array($name, ['search', 'statusFilter', 'teamFilter', 'fromDate', 'toDate', 'currentTab'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'teamFilter', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    public $selectedRequest = null;

    public $requesterShift = null;

    public $recipientShift = null;

    public function updatedCurrentTab(): void
    {
        $this->resetPage();
    }

    public function showDetails($requestId)
    {
        $this->selectedRequest = ShiftSwapRequest::with([
            'requester',
            'recipient',
            'requester.employee.team.supervisor',
            'recipient.employee.team.supervisor',
            'approvals',
            'approvals.approver',
        ])->findOrFail($requestId);

        $date = Carbon::parse($this->selectedRequest->start_date);
        $dayOfWeek = $date->dayOfWeekIso;

        $week = WeeklySchedule::where('week_start_date', '<=', $date->toDateString())
            ->where('week_end_date', '>=', $date->toDateString())
            ->first();

        $this->requesterShift = null;
        $this->recipientShift = null;

        if ($week) {
            // requester_id/recipient_id son users.id; el turno vive en employees.
            $requesterEmployeeId = $this->selectedRequest->requester?->employee?->getKey();
            $recipientEmployeeId = $this->selectedRequest->recipient?->employee?->getKey();

            $this->requesterShift = $requesterEmployeeId
                ? WeeklyScheduleAssignment::withoutGlobalScopes()->with('schedule')
                    ->where('weekly_schedule_id', $week->id)
                    ->where('employee_id', $requesterEmployeeId)
                    ->where('day_of_week', $dayOfWeek)
                    ->first()
                : null;

            $this->recipientShift = $recipientEmployeeId
                ? WeeklyScheduleAssignment::withoutGlobalScopes()->with('schedule')
                    ->where('weekly_schedule_id', $week->id)
                    ->where('employee_id', $recipientEmployeeId)
                    ->where('day_of_week', $dayOfWeek)
                    ->first()
                : null;
        }

        $this->dispatch('modal-show', name: 'swap-details');
    }

    public function approveSwap($requestId)
    {
        try {
            $this->authorize('wfm.swaps.manage');

            $employee = Auth::user()->employee;
            if (! $employee) {
                throw new \RuntimeException('El usuario autenticado debe tener un perfil de empleado asociado para aprobar solicitudes.');
            }

            $swap = ShiftSwapRequest::findOrFail((int) $requestId);
            if (in_array((int) Auth::id(), [(int) $swap->requester_id, (int) $swap->recipient_id], true)) {
                throw new \RuntimeException('No puedes aprobar un intercambio donde participas.');
            }

            $action = app(ApproveShiftSwapAction::class);
            $action->execute((int) $swap->id, (int) Auth::id());

            \Flux::toast('Cambio de turno aprobado y aplicado correctamente.', variant: 'success');
            $this->dispatch('modal-hide', name: 'swap-details');
            $this->selectedRequest = null;
        } catch (\Throwable $e) {
            \Flux::toast('Error al aprobar: '.$e->getMessage(), variant: 'danger');
            $this->dispatch('modal-hide', name: 'swap-details');
            $this->selectedRequest = null;
        }
    }

    public function rejectSwap($requestId, $reason = 'Rechazado por WFM')
    {
        try {
            $this->authorize('wfm.swaps.manage');

            $swap = ShiftSwapRequest::findOrFail((int) $requestId);
            if (in_array((int) Auth::id(), [(int) $swap->requester_id, (int) $swap->recipient_id], true)) {
                throw new \RuntimeException('No puedes rechazar un intercambio donde participas.');
            }

            $action = app(RejectShiftSwapAction::class);
            $request = $action->execute((int) $swap->id, (int) Auth::id(), $reason);

            $dto = new NotificationDTO(
                title: 'Intercambio rechazado',
                message: "Tu solicitud de intercambio para el {$request->start_date->format('d/m/Y')} ha sido rechazada por el supervisor.",
                summary: 'La solicitud no fue aprobada.',
                actionUrl: route('schedules.swap-history'),
                icon: 'x-circle',
                level: 'danger',
                notificationType: NotificationType::ShiftSwapRejected->value,
                facts: [
                    ['label' => 'Periodo', 'value' => $request->start_date->format('d/m/Y')],
                    ['label' => 'Motivo', 'value' => $reason],
                    ['label' => 'Estado', 'value' => 'Rechazado'],
                ],
                recommendation: 'Puedes crear una nueva solicitud para otra fecha.',
                resourceType: 'shift_swap',
                resourceId: (string) $request->id,
            );

            $request->requester?->notify(new SwapStatusChangedNotification($dto));
            $request->recipient?->notify(new SwapStatusChangedNotification($dto));

            \Flux::toast('Cambio de turno rechazado.');
            $this->dispatch('modal-hide', name: 'swap-details');
            $this->selectedRequest = null;
        } catch (\Throwable $e) {
            \Flux::toast('Error al rechazar: '.$e->getMessage(), variant: 'danger');
            $this->dispatch('modal-hide', name: 'swap-details');
            $this->selectedRequest = null;
        }
    }

    public function openDecision($requestId, string $kind)
    {
        if (! in_array($kind, ['approve', 'reject', 'revoke'], true)) {
            return;
        }

        $this->decisionId = $requestId;
        $this->decisionKind = $kind;
        $this->decisionComment = '';
        $this->showDetails($requestId);
        $this->dispatch('modal-show', name: 'swap-decision');
    }

    public function confirmDecision(ApproveShiftSwapAction $approveAction, RejectShiftSwapAction $rejectAction, RevokeApprovedSwapAction $revokeAction)
    {
        if (! $this->decisionId) {
            return;
        }

        $this->validate([
            'decisionComment' => in_array($this->decisionKind, ['reject', 'revoke'], true) ? 'required|string|min:5' : 'nullable|string',
        ], [], ['decisionComment' => 'motivo']);

        try {
            $this->authorize('wfm.swaps.manage');

            $swap = ShiftSwapRequest::findOrFail((int) $this->decisionId);
            if (in_array((int) Auth::id(), [(int) $swap->requester_id, (int) $swap->recipient_id], true)) {
                throw new \RuntimeException('No puedes resolver un intercambio donde participas.');
            }

            if ($this->decisionKind === 'reject') {
                $rejectAction->execute((int) $swap->id, (int) Auth::id(), $this->decisionComment);
                \Flux::toast('Cambio de turno rechazado.');
            } elseif ($this->decisionKind === 'revoke') {
                $revokeAction->execute((int) $swap->id, (int) Auth::id(), $this->decisionComment);
                \Flux::toast('Intercambio revocado: turnos originales restaurados.', variant: 'success');
            } else {
                $approveAction->execute((int) $swap->id, (int) Auth::id());
                \Flux::toast('Cambio de turno aprobado y aplicado correctamente.', variant: 'success');
            }
        } catch (\Throwable $e) {
            \Flux::toast('Error al resolver: '.$e->getMessage(), variant: 'danger');
        }

        $this->decisionId = null;
        $this->decisionKind = '';
        $this->decisionComment = '';
        $this->dispatch('modal-close', name: 'swap-decision');
        $this->selectedRequest = null;
    }

    public function canRevoke($request): bool
    {
        if (! $request || $request->status !== 'approved') {
            return false;
        }

        return Carbon::parse($request->start_date)->gt(now()->startOfDay());
    }

    private function baseQuery()
    {
        $query = ShiftSwapRequest::with(['requester.employee.team', 'recipient.employee.team']);
        $user = Auth::user();

        if ($user) {
            $scopeService = app(WfmOrganizationalScopeService::class);
            $context = $scopeService->resolveContext((int) $user->id, 'schedules.view_all');
            if (! $context->allowsAll()) {
                $visibleEmployeeIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, 'schedules.view_all');
                if ($visibleEmployeeIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where(fn ($q) => $q
                        ->whereHas('requester.employee', fn ($sq) => $sq->whereIn('id', $visibleEmployeeIds))
                        ->orWhereHas('recipient.employee', fn ($sq) => $sq->whereIn('id', $visibleEmployeeIds)));
                }
            }
        }

        if (filled($this->search)) {
            $term = '%'.strtolower(trim($this->search)).'%';
            $query->where(function ($q) use ($term) {
                if (is_numeric(trim($this->search))) {
                    $q->where('id', (int) trim($this->search));
                }
                $q->orWhereHas('requester.employee', fn ($sq) => $sq
                    ->whereRaw('LOWER(first_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$term]));
                $q->orWhereHas('recipient.employee', fn ($sq) => $sq
                    ->whereRaw('LOWER(first_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$term]));
            });
        }

        if (filled($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        if (filled($this->teamFilter)) {
            $teamId = (int) $this->teamFilter;
            $query->where(fn ($q) => $q
                ->whereHas('requester.employee.currentTeamMember', fn ($sq) => $sq->where('team_id', $teamId)->where('is_active', true))
                ->orWhereHas('recipient.employee.currentTeamMember', fn ($sq) => $sq->where('team_id', $teamId)->where('is_active', true)));
        }

        if (filled($this->fromDate)) {
            $query->whereDate('start_date', '>=', $this->fromDate);
        }

        if (filled($this->toDate)) {
            $query->whereDate('start_date', '<=', $this->toDate);
        }

        return $query;
    }

    private function kpiCounts(): array
    {
        $base = $this->baseQuery()->reorder();

        return [
            'ready' => (clone $base)->where('status', 'accepted')->count(),
            'awaiting_peer' => (clone $base)->where('status', 'pending')->count(),
            'approved' => (clone $base)->where('status', 'approved')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
        ];
    }

    public function teamsForFilter()
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        $scopeService = app(WfmOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id, 'schedules.view_all');

        if ($context->allowsAll()) {
            return Team::active()->orderBy('name')->get(['id', 'name']);
        }

        $visibleEmployeeIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, 'schedules.view_all');

        if ($visibleEmployeeIds === []) {
            return collect();
        }

        return Team::active()
            ->whereHas('members', fn ($mq) => $mq->where('is_active', true)->whereIn('employee_id', $visibleEmployeeIds))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function render()
    {
        $query = $this->baseQuery();

        if ($this->currentTab === 'pending') {
            $query->whereIn('status', ['pending', 'accepted'])
                ->orderByRaw("CASE WHEN status = 'accepted' THEN 0 ELSE 1 END")
                ->orderBy('start_date', 'asc');
        } else {
            $query->whereIn('status', ['approved', 'rejected', 'cancelled', 'revoked'])
                ->orderBy('updated_at', 'desc');
        }

        $requests = $query->paginate(15);

        return view('wfm::livewire.wfm-swap-approvals', [
            'requests' => $requests,
            'kpis' => $this->kpiCounts(),
            'teams' => $this->teamsForFilter(),
        ])->layout('layouts.app');
    }
}
