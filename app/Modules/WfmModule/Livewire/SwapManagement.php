<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Actions\ApproveShiftSwapAction;
use App\Modules\WfmModule\Actions\RejectShiftSwapAction;
use App\Modules\WfmModule\Actions\RevokeApprovedSwapAction;
use App\Modules\WfmModule\Actions\ValidateShiftSwapRestrictionsAction;
use App\Modules\WfmModule\Livewire\Forms\ShiftSwapForm;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Modules\WfmModule\Models\WeeklySchedule;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Modules\WfmModule\Notifications\SwapStatusChangedNotification;
use App\Modules\WfmModule\Services\WfmOrganizationalScopeService;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;
use App\Shared\Events\ShiftSwapAccepted;
use App\Shared\Events\ShiftSwapCancelled;
use App\Shared\Events\ShiftSwapRejectedByPeer;
use App\Shared\Events\ShiftSwapRequested;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SwapManagement extends Component
{
    use WithPagination;

    public string $tab = 'mine';

    public string $search = '';

    public string $statusFilter = '';

    public string $teamFilter = '';

    public string $shiftDate = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $sortField = 'start_date';

    public string $sortDir = 'desc';

    // Asistente de creación (mismo flujo que RequestShiftSwap)
    public int $step = 1;

    public ShiftSwapForm $form;

    public ?string $requestedDate = null;

    public ?string $endDate = null;

    public int $recipientId = 0;

    public ?string $reason = null;

    public $requesterAssignment = null;

    public $recipientAssignment = null;

    public $selectedRequest = null;

    public $requesterShift = null;

    public $recipientShift = null;

    public $decisionId = null;

    public string $decisionKind = '';

    public string $decisionComment = '';

    public function mount(): void
    {
        $this->requestedDate = now()->addDay()->format('Y-m-d');
        $this->endDate = now()->addDay()->format('Y-m-d');
        $this->loadAssignments();
    }

    public function updated($name): void
    {
        if (in_array($name, ['search', 'statusFilter', 'teamFilter', 'shiftDate', 'fromDate', 'toDate', 'sortField', 'sortDir', 'tab'], true)) {
            $this->resetPage();
        }

        if (in_array($name, ['requestedDate', 'endDate', 'recipientId'], true)) {
            if ($name === 'requestedDate' && $this->endDate && Carbon::parse($this->endDate)->lt(Carbon::parse($this->requestedDate))) {
                $this->endDate = $this->requestedDate;
            }
            $this->loadAssignments();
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
        $this->reset(['search', 'statusFilter', 'teamFilter', 'shiftDate', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    public function allowedTabs(): array
    {
        $tabs = ['mine', 'received'];

        if ($this->canWfm()) {
            $tabs[] = 'pending';
            $tabs[] = 'all';
        }

        return $tabs;
    }

    public function canWfm(): bool
    {
        return (bool) Auth::user()?->can('wfm.swaps.manage');
    }

    // ── Bandeja ──────────────────────────────────────────────

    private function baseQuery(): Builder
    {
        $uid = Auth::id();
        $query = ShiftSwapRequest::query()->with([
            'requester.employee.team', 'recipient.employee.team', 'approvals', 'approvals.approver',
        ]);

        if ($this->tab === 'received') {
            return $query->where('recipient_id', $uid)->where('status', 'pending');
        }

        if ($this->tab === 'pending') {
            if (! $this->canWfm()) {
                return $query->whereRaw('1 = 0');
            }

            return $this->applyOrganizationalScope($query->whereIn('status', ['pending', 'accepted']));
        }

        if ($this->tab === 'all') {
            if (! $this->canWfm()) {
                return $query->whereRaw('1 = 0');
            }

            return $this->applyOrganizationalScope($query);
        }

        return $query->where(fn ($q) => $q->where('requester_id', $uid)->orWhere('recipient_id', $uid));
    }

    private function applyFilters(Builder $query): Builder
    {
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

        if (filled($this->shiftDate)) {
            $d = $this->shiftDate;
            $query->whereDate('start_date', '<=', $d)->where(fn ($q) => $q
                ->whereNull('end_date')->orWhereDate('end_date', '>=', $d));
        }

        if (filled($this->fromDate)) {
            $query->whereDate('created_at', '>=', $this->fromDate);
        }

        if (filled($this->toDate)) {
            $query->whereDate('created_at', '<=', $this->toDate);
        }

        if ($this->tab === 'pending' && ! filled($this->statusFilter)) {
            $query->orderByRaw("CASE WHEN status = 'accepted' THEN 0 ELSE 1 END");
        }

        $field = in_array($this->sortField, ['start_date', 'created_at'], true) ? $this->sortField : 'start_date';

        return $query->orderBy($field, $this->sortDir === 'asc' ? 'asc' : 'desc');
    }

    private function kpiCounts(): array
    {
        $base = $this->applyFilters($this->baseQuery())->reorder();
        $statuses = (clone $base)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'total' => (clone $base)->count(),
            'pending' => (int) ($statuses['pending'] ?? 0),
            'accepted' => (int) ($statuses['accepted'] ?? 0),
            'approved' => (int) ($statuses['approved'] ?? 0),
            'rejected' => (int) ($statuses['rejected'] ?? 0),
            'cancelled' => (int) ($statuses['cancelled'] ?? 0),
        ];
    }

    private function applyOrganizationalScope(Builder $query): Builder
    {
        $user = Auth::user();
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $scopeService = app(WfmOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id, 'schedules.view_all');
        if ($context->allowsAll()) {
            return $query;
        }

        $visibleEmployeeIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $user->employee?->id, 'schedules.view_all');
        if ($visibleEmployeeIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn ($q) => $q
            ->whereHas('requester.employee', fn ($sq) => $sq->whereIn('id', $visibleEmployeeIds))
            ->orWhereHas('recipient.employee', fn ($sq) => $sq->whereIn('id', $visibleEmployeeIds)));
    }

    private function teamsForFilter()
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

    // ── Detalle ──────────────────────────────────────────────

    public function showDetails($requestId)
    {
        $uid = Auth::id();
        $query = ShiftSwapRequest::with([
            'requester', 'recipient', 'requester.employee.team', 'recipient.employee.team',
            'approvals', 'approvals.approver',
        ])->where('id', $requestId);

        if (! $this->canWfm()) {
            $query->where(fn ($q) => $q->where('requester_id', $uid)->orWhere('recipient_id', $uid));
        }

        $this->selectedRequest = $query->firstOrFail();

        $date = Carbon::parse($this->selectedRequest->start_date);
        $dayOfWeek = $date->dayOfWeekIso;

        $week = WeeklySchedule::where('week_start_date', '<=', $date->toDateString())
            ->where('week_end_date', '>=', $date->toDateString())
            ->first();

        $this->requesterShift = null;
        $this->recipientShift = null;

        if ($week) {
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

    // ── Par: aceptar / rechazar ──────────────────────────────

    public function acceptSwap($requestId)
    {
        $employee = Auth::user()->employee;
        $request = ShiftSwapRequest::with(['requester.employee.team', 'recipient.employee'])
            ->where('id', $requestId)
            ->where('recipient_id', Auth::id())
            ->where('status', 'pending')
            ->firstOrFail();

        try {
            app(ValidateShiftSwapRestrictionsAction::class)->execute(
                (int) $request->requester_id,
                (int) $request->recipient_id,
                $request->start_date,
                (int) $request->id,
            );
        } catch (\RuntimeException $e) {
            \Flux::toast($e->getMessage(), variant: 'danger');
            $this->dispatch('modal-close', name: 'swap-details');

            return;
        }

        $request->update(['status' => 'accepted']);

        ShiftSwapAccepted::dispatch($request, $employee->id);

        $dateStr = $request->start_date->format('d/m/Y');

        if ($request->requester) {
            $dto = new NotificationDTO(
                title: 'Intercambio aceptado',
                message: "{$employee->full_name} ha aceptado tu solicitud de intercambio para el {$dateStr}.",
                summary: 'Tu solicitud de intercambio ha sido aceptada. Pendiente por aprobación de WFM.',
                actionUrl: route('schedules.swap-management', [], false),
                icon: 'check-circle',
                level: 'success',
                notificationType: NotificationType::ShiftSwapAccepted->value,
                facts: [
                    ['label' => 'Periodo', 'value' => $dateStr],
                    ['label' => 'Aceptado por', 'value' => $employee->full_name],
                    ['label' => 'Estado', 'value' => 'Aceptado — Pendiente de aprobación WFM'],
                ],
                recommendation: 'Espera la aprobación del equipo WFM.',
                resourceType: 'shift_swap',
                resourceId: (string) $request->id,
            );
            $request->requester->notify(new SwapStatusChangedNotification($dto));
        }

        $this->notifyCoordinator($request->requester?->employee?->manager, $request->requester?->employee, $employee, $dateStr, (int) $request->id);
        $this->notifyCoordinator($request->recipient?->employee?->manager, $request->recipient?->employee, $request->requester?->employee, $dateStr, (int) $request->id);

        \Flux::toast('Has aceptado el intercambio de turno.', variant: 'success');
        $this->dispatch('modal-close', name: 'swap-details');
    }

    public function rejectSwap($requestId)
    {
        $employee = Auth::user()->employee;
        $request = ShiftSwapRequest::with(['requester'])->where('id', $requestId)
            ->where('recipient_id', Auth::id())
            ->where('status', 'pending')
            ->firstOrFail();

        $request->update(['status' => 'rejected']);

        ShiftSwapRejectedByPeer::dispatch($request, $employee->id);

        if ($request->requester) {
            $dto = new NotificationDTO(
                title: 'Intercambio rechazado',
                message: "{$employee->full_name} ha rechazado tu solicitud de intercambio para el {$request->start_date->format('d/m/Y')}.",
                summary: 'Tu solicitud de intercambio ha sido rechazada por el destinatario.',
                actionUrl: route('schedules.swap-management', [], false),
                icon: 'x-circle',
                level: 'danger',
                notificationType: NotificationType::ShiftSwapRejected->value,
                facts: [
                    ['label' => 'Periodo', 'value' => $request->start_date->format('d/m/Y')],
                    ['label' => 'Estado', 'value' => 'Rechazado'],
                ],
                recommendation: 'Puedes crear una nueva solicitud para otra fecha.',
                resourceType: 'shift_swap',
                resourceId: (string) $request->id,
            );
            $request->requester->notify(new SwapStatusChangedNotification($dto));
        }

        \Flux::toast('Has rechazado el intercambio de turno.');
        $this->dispatch('modal-close', name: 'swap-details');
    }

    private function notifyCoordinator(?Employee $coordinator, $operator, $otherOperator, string $dateStr, int $requestId): void
    {
        if (! $coordinator?->user) {
            return;
        }

        $dto = new NotificationDTO(
            title: 'Intercambio aceptado — pendiente de aprobación',
            message: "{$operator->full_name} y {$otherOperator->full_name} han acordado un intercambio para el {$dateStr}.",
            summary: "{$operator->full_name} y {$otherOperator->full_name} acordaron un intercambio. Requiere aprobación de WFM.",
            actionUrl: route('schedules.swap-management', [], false),
            icon: 'arrows-right-left',
            level: 'info',
            notificationType: NotificationType::ShiftSwapAccepted->value,
            facts: [
                ['label' => 'Periodo', 'value' => $dateStr],
                ['label' => 'Participantes', 'value' => "{$operator->full_name}, {$otherOperator->full_name}"],
                ['label' => 'Estado', 'value' => 'Pendiente de aprobación WFM'],
            ],
            recommendation: 'Revisa y aprueba o rechaza la solicitud.',
            resourceType: 'shift_swap',
            resourceId: (string) $requestId,
        );
        $coordinator->user->notify(new SwapStatusChangedNotification($dto));
    }

    public function cancelSwap($requestId)
    {
        $employee = Auth::user()->employee;
        $request = ShiftSwapRequest::where('id', $requestId)
            ->where('requester_id', Auth::id())
            ->where('status', 'pending')
            ->firstOrFail();

        $request->update(['status' => 'cancelled']);

        ShiftSwapCancelled::dispatch($request, $employee->id);

        if ($request->recipient) {
            $dto = new NotificationDTO(
                title: 'Solicitud de intercambio cancelada',
                message: "{$employee->full_name} ha cancelado la solicitud de intercambio para el {$request->start_date->format('d/m/Y')}.",
                summary: 'El solicitante ha cancelado la solicitud de intercambio.',
                actionUrl: route('schedules.swap-management', [], false),
                icon: 'x-circle',
                level: 'warning',
                notificationType: NotificationType::ShiftSwapCancelled->value,
                facts: [
                    ['label' => 'Periodo', 'value' => $request->start_date->format('d/m/Y')],
                    ['label' => 'Estado', 'value' => 'Cancelado'],
                ],
                resourceType: 'shift_swap',
                resourceId: (string) $request->id,
            );
            $request->recipient->notify(new SwapStatusChangedNotification($dto));
        }

        \Flux::toast('Solicitud cancelada correctamente.');
        $this->dispatch('modal-close', name: 'swap-details');
    }

    // ── WFM: aprobar / rechazar ───────────────────────────────

    public function openDecision($requestId, string $kind)
    {
        if (! in_array($kind, ['approve', 'reject', 'revoke'], true)) {
            return;
        }

        $this->decisionId = $requestId;
        $this->decisionKind = $kind;
        $this->decisionComment = '';
        $this->dispatch('modal-show', name: 'swap-decision');
    }

    public function confirmDecision(ApproveShiftSwapAction $approveAction, RejectShiftSwapAction $rejectAction, RevokeApprovedSwapAction $revokeAction)
    {
        try {
            $this->authorize('wfm.swaps.manage');
        } catch (\Throwable $e) {
            $this->addError('decisionComment', 'No tienes permiso para resolver intercambios.');

            return;
        }

        if (! $this->decisionId) {
            return;
        }

        $this->validate([
            'decisionComment' => in_array($this->decisionKind, ['reject', 'revoke'], true) ? 'required|string|min:5' : 'nullable|string',
        ], [], ['decisionComment' => 'motivo']);

        $request = ShiftSwapRequest::findOrFail($this->decisionId);

        if (in_array(Auth::id(), [(int) $request->requester_id, (int) $request->recipient_id], true)) {
            $this->addError('decisionComment', 'No puedes resolver un intercambio donde participas.');

            return;
        }

        try {
            if ($this->decisionKind === 'reject') {
                $resolved = $rejectAction->execute((int) $request->id, (int) Auth::id(), $this->decisionComment);

                $dto = new NotificationDTO(
                    title: 'Intercambio rechazado',
                    message: "Tu solicitud de intercambio para el {$resolved->start_date->format('d/m/Y')} ha sido rechazada por el supervisor.",
                    summary: 'La solicitud no fue aprobada.',
                    actionUrl: route('schedules.swap-management'),
                    icon: 'x-circle',
                    level: 'danger',
                    notificationType: NotificationType::ShiftSwapRejected->value,
                    facts: [
                        ['label' => 'Periodo', 'value' => $resolved->start_date->format('d/m/Y')],
                        ['label' => 'Motivo', 'value' => $this->decisionComment],
                        ['label' => 'Estado', 'value' => 'Rechazado'],
                    ],
                    recommendation: 'Puedes crear una nueva solicitud para otra fecha.',
                    resourceType: 'shift_swap',
                    resourceId: (string) $resolved->id,
                );
                $resolved->requester?->notify(new SwapStatusChangedNotification($dto));
                $resolved->recipient?->notify(new SwapStatusChangedNotification($dto));

                \Flux::toast('Cambio de turno rechazado.');
            } elseif ($this->decisionKind === 'revoke') {
                $revokeAction->execute((int) $request->id, (int) Auth::id(), $this->decisionComment);
                \Flux::toast('Intercambio revocado: turnos originales restaurados.', variant: 'success');
            } else {
                $approveAction->execute((int) $request->id, (int) Auth::id());
                \Flux::toast('Cambio de turno aprobado y aplicado correctamente.', variant: 'success');
            }
        } catch (\Throwable $e) {
            \Flux::toast('Error al resolver: '.$e->getMessage(), variant: 'danger');
            $this->dispatch('modal-close', name: 'swap-decision');
            $this->decisionId = null;

            return;
        }

        $this->decisionId = null;
        $this->decisionKind = '';
        $this->decisionComment = '';
        $this->dispatch('modal-close', name: 'swap-decision');
    }

    public function canRevoke($request): bool
    {
        if (! $request || $request->status !== 'approved') {
            return false;
        }

        return Carbon::parse($request->start_date)->gt(now()->startOfDay());
    }

    // ── Asistente de creación ─────────────────────────────────

    public function openCreate()
    {
        $this->step = 1;
        $this->recipientId = 0;
        $this->reason = null;
        $this->requestedDate = now()->addDay()->format('Y-m-d');
        $this->endDate = now()->addDay()->format('Y-m-d');
        $this->loadAssignments();
        $this->dispatch('modal-show', name: 'swap-create');
    }

    public function goStep(int $step): void
    {
        if ($step === 2 && ! $this->requesterAssignment) {
            $this->addError('requestedDate', 'Debes tener un turno asignado en la fecha seleccionada.');

            return;
        }

        if ($step === 3 && ! $this->recipientId) {
            $this->addError('recipientId', 'Selecciona un compañero para continuar.');

            return;
        }

        if ($step === 4) {
            foreach ($this->conditionChecks() as $check) {
                if ($check['level'] === 'error') {
                    $this->addError('general', $check['message']);

                    return;
                }
            }
        }

        $this->step = max(1, min(4, $step));
    }

    public function conditionChecks(): array
    {
        $checks = [];
        $requester = Auth::user()->employee;

        $recipient = $this->recipientId ? Employee::with('position')->find($this->recipientId) : null;

        $checks[] = [
            'label' => 'Mismo cargo',
            'level' => $recipient && $requester && $recipient->position_id === $requester->position_id ? 'ok' : 'error',
            'message' => $recipient ? "Solo puedes intercambiar con compañeros de tu cargo ({$requester->position?->name})." : 'Selecciona un compañero.',
        ];

        $bothAssigned = $this->requesterAssignment && $this->recipientAssignment;
        $checks[] = [
            'label' => 'Turnos asignados',
            'level' => $bothAssigned ? 'ok' : 'error',
            'message' => 'Ambos deben tener turno asignado ese día.',
        ];

        if ($bothAssigned) {
            $checks[] = [
                'label' => 'Turnos distintos',
                'level' => $this->requesterAssignment->schedule_id !== $this->recipientAssignment->schedule_id ? 'ok' : 'error',
                'message' => 'No puedes intercambiar con quien tiene tu mismo turno.',
            ];
        }

        if ($requester && $recipient && $this->requestedDate) {
            $swapStart = $this->requestedDate;
            $swapEnd = $this->endDate ?: $this->requestedDate;

            $existing = ShiftSwapRequest::whereIn('status', ['pending', 'accepted'])
                ->where(fn ($q) => $q
                    ->where(fn ($qq) => $qq->where('requester_id', $requester->user_id)->where('recipient_id', $recipient->user_id))
                    ->orWhere(fn ($qq) => $qq->where('requester_id', $recipient->user_id)->where('recipient_id', $requester->user_id)))
                ->where('start_date', '<=', $swapEnd)
                ->whereRaw('COALESCE(end_date, start_date) >= ?', [$swapStart])
                ->exists();

            $checks[] = [
                'label' => 'Sin solapamiento',
                'level' => $existing ? 'error' : 'ok',
                'message' => 'Ya existe un intercambio pendiente/aceptado entre ambos para esas fechas.',
            ];

            if ($requester->user_id && $recipient->user_id) {
                try {
                    app(ValidateShiftSwapRestrictionsAction::class)->execute(
                        (int) $requester->user_id,
                        (int) $recipient->user_id,
                        $swapStart,
                    );
                    $checks[] = [
                        'label' => 'Límites e inhabilitaciones',
                        'level' => 'ok',
                        'message' => 'Dentro del límite mensual del equipo y sin inhabilitación por ausencia.',
                    ];
                } catch (\RuntimeException $e) {
                    $checks[] = [
                        'label' => 'Límites e inhabilitaciones',
                        'level' => 'error',
                        'message' => $e->getMessage(),
                    ];
                }
            }
        }

        return $checks;
    }

    public function peersForCreate()
    {
        $currentEmployee = Auth::user()->employee;
        if (! $currentEmployee || ! $this->requestedDate || ! $this->requesterAssignment) {
            return collect();
        }

        $date = Carbon::parse($this->requestedDate);
        $dayOfWeek = $date->dayOfWeekIso;

        $hasAssignmentSubquery = WeeklyScheduleAssignment::select('employee_id')
            ->whereColumn('employee_id', 'employees.id')
            ->where('day_of_week', $dayOfWeek)
            ->whereHas('weeklySchedule', fn ($q) => $q
                ->whereDate('week_start_date', '<=', $date->toDateString())
                ->whereDate('week_end_date', '>=', $date->toDateString()));

        $diffAssignmentSubquery = WeeklyScheduleAssignment::select('employee_id')
            ->whereColumn('employee_id', 'employees.id')
            ->where('day_of_week', $dayOfWeek)
            ->where('schedule_id', $this->requesterAssignment->schedule_id)
            ->whereHas('weeklySchedule', fn ($q) => $q
                ->whereDate('week_start_date', '<=', $date->toDateString())
                ->whereDate('week_end_date', '>=', $date->toDateString()));

        return Employee::with(['team', 'position'])
            ->where('position_id', $currentEmployee->position_id)
            ->where('id', '!=', $currentEmployee->id)
            ->whereExists($hasAssignmentSubquery)
            ->whereNotExists($diffAssignmentSubquery)
            ->get();
    }

    public function loadAssignments()
    {
        $requester = Auth::user()->employee;
        if (! $requester || ! $this->requestedDate) {
            return;
        }

        $date = Carbon::parse($this->requestedDate);
        $dayOfWeek = $date->dayOfWeekIso;

        $week = WeeklySchedule::whereDate('week_start_date', '<=', $date->toDateString())
            ->whereDate('week_end_date', '>=', $date->toDateString())
            ->first();

        if (! $week) {
            $this->requesterAssignment = null;
            $this->recipientAssignment = null;

            return;
        }

        $this->requesterAssignment = WeeklyScheduleAssignment::with('schedule')
            ->where('weekly_schedule_id', $week->id)
            ->where('employee_id', $requester->id)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        $this->recipientAssignment = $this->recipientId
            ? WeeklyScheduleAssignment::with('schedule')
                ->where('weekly_schedule_id', $week->id)
                ->where('employee_id', $this->recipientId)
                ->where('day_of_week', $dayOfWeek)
                ->first()
            : null;
    }

    public function submitCreate()
    {
        $this->form->requestedDate = $this->requestedDate ?? '';
        $this->form->endDate = $this->endDate;
        $this->form->recipientId = $this->recipientId;
        $this->form->reason = $this->reason;

        $this->form->validate();

        $requester = Auth::user()->employee;
        if (! $requester) {
            $this->addError('general', 'No tienes un perfil de empleado asociado.');

            return;
        }

        $recipient = Employee::with('position')->find($this->recipientId);

        if (! $recipient || $recipient->position_id !== $requester->position_id) {
            $this->addError('recipientId', "Solo puedes solicitar cambios de turno a compañeros con tu mismo cargo ({$requester->position?->name}).");

            return;
        }

        if (! $recipient->user_id) {
            $this->addError('recipientId', 'El compañero seleccionado no tiene una cuenta de usuario activa.');

            return;
        }

        if (! $this->requesterAssignment || ! $this->recipientAssignment) {
            $this->addError('general', 'Ambos empleados deben tener turnos asignados ese día para realizar un intercambio (swap).');

            return;
        }

        if ($this->requesterAssignment->schedule_id === $this->recipientAssignment->schedule_id) {
            $this->addError('recipientId', 'No puedes realizar un swap con un compañero que tiene tu mismo turno.');

            return;
        }

        $swapStart = $this->requestedDate;
        $swapEnd = $this->endDate ?: $this->requestedDate;

        $existingSwap = ShiftSwapRequest::whereIn('status', ['pending', 'accepted'])
            ->where(fn ($q) => $q
                ->where(fn ($qq) => $qq->where('requester_id', $requester->user_id)->where('recipient_id', $recipient->user_id))
                ->orWhere(fn ($qq) => $qq->where('requester_id', $recipient->user_id)->where('recipient_id', $requester->user_id)))
            ->where('start_date', '<=', $swapEnd)
            ->whereRaw('COALESCE(end_date, start_date) >= ?', [$swapStart])
            ->exists();

        if ($existingSwap) {
            $this->addError('general', 'Ya existe una solicitud de intercambio pendiente entre ambos empleados para las fechas seleccionadas.');

            return;
        }

        try {
            app(ValidateShiftSwapRestrictionsAction::class)->execute(
                (int) $requester->user_id,
                (int) $recipient->user_id,
                $swapStart,
            );
        } catch (\RuntimeException $e) {
            $this->addError('general', $e->getMessage());

            return;
        }

        $swapRequest = ShiftSwapRequest::create([
            'requester_id' => $requester->user_id,
            'recipient_id' => $recipient->user_id,
            'start_date' => $this->requestedDate,
            'end_date' => $this->endDate ?: $this->requestedDate,
            'status' => 'pending',
            'reason' => $this->reason,
            'requester_assignment_snapshot' => $this->requesterAssignment->toArray(),
            'recipient_assignment_snapshot' => $this->recipientAssignment->toArray(),
        ]);

        ShiftSwapRequested::dispatch($swapRequest);

        $this->dispatch('modal-close', name: 'swap-create');
        \Flux::toast('Solicitud de cambio de turno enviada correctamente.', variant: 'success');

        $this->step = 1;
        $this->tab = 'mine';
        $this->resetPage();
    }

    public function render()
    {
        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'mine';
        }

        $leaves = $this->applyFilters($this->baseQuery())->paginate(10);

        return view('wfm::livewire.swap-management', [
            'requests' => $leaves,
            'kpis' => $this->kpiCounts(),
            'canWfm' => $this->canWfm(),
            'teams' => $this->teamsForFilter(),
            'currentUserId' => Auth::id(),
        ])->layout('layouts.app', ['title' => 'Gestionar Cambios de Turno']);
    }
}
