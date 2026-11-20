<div class="space-y-4 flex-1 flex flex-col">
    {{-- A. Encabezado --}}
    <div data-tour="swap-approvals-header" class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <flux:heading size="xl">Aprobar Cambios</flux:heading>
            <flux:subheading>Consulta y gestiona las solicitudes de intercambio de turnos pendientes de resolución por el área WFM.</flux:subheading>
        </div>
        <div class="flex items-center gap-2">
            <x-wfm.tour-button :tour="'wfm.swap-approvals'" />
            <div class="flex gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-md">
                <flux:button wire:click="$set('currentTab', 'pending')" variant="{{ $currentTab === 'pending' ? 'filled' : 'ghost' }}" size="sm">Pendientes</flux:button>
                <flux:button wire:click="$set('currentTab', 'processed')" variant="{{ $currentTab === 'processed' ? 'filled' : 'ghost' }}" size="sm">Tramitadas</flux:button>
            </div>
        </div>
    </div>

    {{-- B. Indicadores --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-4" aria-label="Indicadores de gestión">
        <x-wfm.kpi :value="$kpis['ready']" label="Listas para resolver" comparison="aceptadas por el par" icon="check-badge" color="success" />
        <x-wfm.kpi :value="$kpis['awaiting_peer']" label="En espera del par" icon="clock" color="warning" />
        <x-wfm.kpi :value="$kpis['approved']" label="Aprobadas" icon="check" color="info" />
        <x-wfm.kpi :value="$kpis['rejected']" label="Rechazadas" icon="x-circle" color="danger" />
    </div>

    {{-- C. Filtros --}}
    <flux:card class="p-3 !rounded-md">
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
            <div class="min-w-0 flex-1 sm:basis-56">
                <flux:input wire:model.live.debounce.400ms="search" placeholder="Buscar por colaborador o # solicitud…" icon="magnifying-glass" aria-label="Buscar solicitudes" />
            </div>
            <div class="w-full sm:w-44">
                <flux:select wire:model.live="statusFilter" aria-label="Filtrar por estado">
                    <flux:select.option value="">Todos los estados</flux:select.option>
                    @if($currentTab === 'pending')
                        <flux:select.option value="accepted">Aceptado por par</flux:select.option>
                        <flux:select.option value="pending">Pendiente del par</flux:select.option>
                    @else
                        <flux:select.option value="approved">Aprobado</flux:select.option>
                        <flux:select.option value="revoked">Revocado</flux:select.option>
                        <flux:select.option value="rejected">Rechazado</flux:select.option>
                        <flux:select.option value="cancelled">Cancelado</flux:select.option>
                    @endif
                </flux:select>
            </div>
            <div class="w-full sm:w-48">
                <flux:select wire:model.live="teamFilter" aria-label="Filtrar por equipo">
                    <flux:select.option value="">Todos los equipos</flux:select.option>
                    @foreach($teams as $team)
                        <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="fromDate" aria-label="Fecha efectiva desde" /></div>
            <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="toDate" aria-label="Fecha efectiva hasta" /></div>
            <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
        </div>
        <p class="mt-2 text-xs text-slate-500 tabular-nums" wire:loading.remove wire:target="search,statusFilter,teamFilter,fromDate,toDate,currentTab">{{ $requests->total() }} resultado(s)</p>
        <p class="mt-2 text-xs text-[#006398] font-medium" wire:loading wire:target="search,statusFilter,teamFilter,fromDate,toDate,currentTab">Cargando…</p>
    </flux:card>

    {{-- D. Bandeja --}}
    <flux:card data-tour="swap-approvals-list" class="p-0 overflow-hidden !rounded-md">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left border-collapse">
                <thead>
                    <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Solicitud</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Colaboradores</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Intercambio</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Fecha efectiva</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Estado</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y dark:divide-slate-800">
                    @forelse($requests as $request)
                        @php
                            $reqEmp = $request->requester?->employee;
                            $recEmp = $request->recipient?->employee;
                            $reqSnap = $request->requester_assignment_snapshot ?? [];
                            $recSnap = $request->recipient_assignment_snapshot ?? [];
                            $reqTime = !empty($reqSnap['start_time']) ? \Illuminate\Support\Carbon::parse($reqSnap['start_time'])->format('H:i') . '–' . \Illuminate\Support\Carbon::parse($recSnap['end_time'] ?? $reqSnap['end_time'] ?? $reqSnap['start_time'])->format('H:i') : null;
                            $recTime = !empty($recSnap['start_time']) ? \Illuminate\Support\Carbon::parse($recSnap['start_time'])->format('H:i') . '–' . \Illuminate\Support\Carbon::parse($reqSnap['end_time'] ?? $recSnap['end_time'] ?? $recSnap['start_time'])->format('H:i') : null;
                            $variant = match($request->status) {
                                'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'neutral', 'revoked' => 'warning',
                                'accepted' => 'success', default => 'warning'
                            };
                            $statusLabel = match($request->status) {
                                'pending' => 'Pendiente del par', 'accepted' => 'Aceptado por par', 'approved' => 'Aprobado',
                                'rejected' => 'Rechazado', 'cancelled' => 'Cancelado', 'revoked' => 'Revocado', default => ucfirst($request->status)
                            };
                            $canResolve = $request->status === 'accepted';
                        @endphp
                        <tr wire:key="swap-{{ $request->id }}" @class(['hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity', 'border-l-2 !border-l-emerald-400' => $request->status === 'accepted', 'border-l-2 !border-l-amber-400' => $request->status === 'pending'])>
                            <td class="py-2 px-4">
                                <span class="font-mono text-xs font-bold tabular-nums">#{{ $request->id }}</span>
                                <span class="block text-[10px] text-slate-500 tabular-nums">{{ $request->created_at->format('d/m/Y H:i') }}</span>
                            </td>
                            <td class="py-2 px-4 text-sm">
                                <p class="font-bold truncate max-w-[180px]">{{ $reqEmp?->full_name ?? '—' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $reqEmp?->team?->name ?? '' }}</p>
                                <p class="font-bold truncate max-w-[180px] mt-1">{{ $recEmp?->full_name ?? '—' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $recEmp?->team?->name ?? '' }}</p>
                            </td>
                            <td class="py-2 px-4 text-xs tabular-nums">
                                @if($reqTime && $recTime)
                                    <span class="inline-flex items-center gap-1 rounded-[3px] border border-[#006398]/25 bg-[#006398]/10 px-1.5 py-1 font-bold text-[#00476e]">{{ \Illuminate\Support\Carbon::parse($reqSnap['start_time'])->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($reqSnap['end_time'])->format('H:i') }}</span>
                                    <span class="text-slate-400">⇄</span>
                                    <span class="inline-flex items-center gap-1 rounded-[3px] border border-slate-200 px-1.5 py-1 font-bold text-slate-700">{{ \Illuminate\Support\Carbon::parse($recSnap['start_time'])->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($recSnap['end_time'])->format('H:i') }}</span>
                                @else
                                    <span class="text-slate-400">Ver detalle</span>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-sm tabular-nums">
                                {{ $request->start_date->format('d M, Y') }}
                                @if($request->end_date && $request->end_date->gt($request->start_date))
                                    <span class="block text-[11px] text-slate-500">al {{ $request->end_date->format('d M, Y') }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-4"><flux:badge size="sm" :variant="$variant">{{ $statusLabel }}</flux:badge></td>
                            <td data-tour="swap-approvals-actions" class="py-2 px-4 text-right">
                                <flux:dropdown>
                                    <flux:button variant="subtle" size="sm" icon="ellipsis-horizontal" aria-label="Acciones de la solicitud #{{ $request->id }}" />
                                    <flux:menu>
                                        <flux:menu.item wire:click="showDetails({{ $request->id }})" icon="eye">Ver detalle</flux:menu.item>
                                        @can('wfm.swaps.manage')
                                            @if($canResolve)
                                                <flux:menu.item wire:click="openDecision({{ $request->id }}, 'approve')" icon="check-circle">Aprobar y aplicar…</flux:menu.item>
                                                <flux:menu.item wire:click="openDecision({{ $request->id }}, 'reject')" variant="danger" icon="x-circle">Rechazar con motivo…</flux:menu.item>
                                            @endif
                                        @endcan
                                    </flux:menu>
                                </flux:dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-0">
                            <div class="flex flex-col items-center justify-center py-10 text-center">
                                <flux:icon name="arrows-right-left" class="mb-3 size-8 text-slate-300" />
                                <flux:heading size="sm">{{ filled($search) || filled($statusFilter) || filled($teamFilter) || filled($fromDate) || filled($toDate) ? 'Sin resultados' : ($currentTab === 'pending' ? 'Sin solicitudes pendientes' : 'Sin solicitudes tramitadas') }}</flux:heading>
                                <flux:subheading>{{ filled($search) || filled($statusFilter) || filled($teamFilter) || filled($fromDate) || filled($toDate) ? 'Ajuste los filtros para ampliar la búsqueda.' : ($currentTab === 'pending' ? 'No hay intercambios por resolver.' : 'Aún no se han resuelto solicitudes.') }}</flux:subheading>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div class="p-4 border-t dark:border-slate-800">{{ $requests->links() }}</div>
        @endif
    </flux:card>

    {{-- E. Detalle --}}
    <flux:modal name="swap-details" class="w-full max-w-2xl space-y-4">
        @if($selectedRequest)
            @php
                $dReqEmp = $selectedRequest->requester?->employee;
                $dRecEmp = $selectedRequest->recipient?->employee;
                $dVariant = match($selectedRequest->status) {
                    'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'neutral', 'revoked' => 'warning',
                    'accepted' => 'success', default => 'warning'
                };
                $dStatus = match($selectedRequest->status) {
                    'pending' => 'Pendiente del par', 'accepted' => 'Aceptado por par', 'approved' => 'Aprobado',
                    'rejected' => 'Rechazado', 'cancelled' => 'Cancelado', 'revoked' => 'Revocado', default => ucfirst($selectedRequest->status)
                };
            @endphp
            <div>
                <flux:heading size="lg">Intercambio #{{ $selectedRequest->id }}</flux:heading>
                <flux:subheading>Solicitado el {{ $selectedRequest->created_at->format('d M, Y H:i') }} · Fecha efectiva {{ $selectedRequest->start_date->format('d M, Y') }}</flux:subheading>
            </div>
            <div class="flex items-center justify-between rounded-[4px] border border-slate-200 bg-slate-50 dark:bg-slate-900 px-3 py-2">
                <span class="text-xs font-bold uppercase text-slate-500">Estado actual</span>
                <flux:badge size="sm" :variant="$dVariant">{{ $dStatus }}</flux:badge>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Colaborador A · entrega</p>
                    <p class="text-sm font-bold">{{ $dReqEmp?->full_name ?? '—' }}</p>
                    <p class="text-[11px] text-slate-500">{{ $dReqEmp?->team?->name ?? '' }}{{ $dReqEmp?->team?->supervisor ? ' · Sup. ' . $dReqEmp->team->supervisor->name : '' }}</p>
                    @if($requesterShift)
                        <p class="mt-1 text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($requesterShift->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($requesterShift->end_time)->format('H:i') }}</p>
                        <p class="text-[11px] text-slate-500">{{ $requesterShift->schedule->name ?? '' }}{{ $requesterShift->lunch_start_time ? ' · Almuerzo ' . \Illuminate\Support\Carbon::parse($requesterShift->lunch_start_time)->format('H:i') : '' }}{{ $requesterShift->break_start_time ? ' · Descanso ' . \Illuminate\Support\Carbon::parse($requesterShift->break_start_time)->format('H:i') : '' }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">Sin turno registrado ese día</p>
                    @endif
                </div>
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Colaborador B · entrega</p>
                    <p class="text-sm font-bold">{{ $dRecEmp?->full_name ?? '—' }}</p>
                    <p class="text-[11px] text-slate-500">{{ $dRecEmp?->team?->name ?? '' }}{{ $dRecEmp?->team?->supervisor ? ' · Sup. ' . $dRecEmp->team->supervisor->name : '' }}</p>
                    @if($recipientShift)
                        <p class="mt-1 text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($recipientShift->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($recipientShift->end_time)->format('H:i') }}</p>
                        <p class="text-[11px] text-slate-500">{{ $recipientShift->schedule->name ?? '' }}{{ $recipientShift->lunch_start_time ? ' · Almuerzo ' . \Illuminate\Support\Carbon::parse($recipientShift->lunch_start_time)->format('H:i') : '' }}{{ $recipientShift->break_start_time ? ' · Descanso ' . \Illuminate\Support\Carbon::parse($recipientShift->break_start_time)->format('H:i') : '' }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">Sin turno registrado ese día</p>
                    @endif
                </div>
            </div>
            @if($selectedRequest->reason)
                <p class="text-sm p-3 bg-slate-50 dark:bg-slate-900 rounded-md border italic">"{{ $selectedRequest->reason }}"</p>
            @endif
            {{-- Consentimiento + historial --}}
            <ol class="space-y-0">
                <li class="relative flex gap-3 pb-4">
                    <span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>
                    <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-[#006398]/30 bg-[#006398]/10 text-[#006398]"><flux:icon name="plus" size="xs" /></span>
                    <div class="pt-1">
                        <p class="text-[13px] font-semibold text-slate-900">Solicitud creada por {{ $dReqEmp?->full_name ?? '—' }}</p>
                        <p class="text-[11px] text-slate-500 tabular-nums">{{ $selectedRequest->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                </li>
                <li class="relative flex gap-3 {{ $selectedRequest->approvals->isNotEmpty() ? 'pb-4' : '' }}">
                    @if($selectedRequest->approvals->isNotEmpty())<span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>@endif
                    <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border {{ $selectedRequest->status === 'pending' ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}"><flux:icon name="{{ $selectedRequest->status === 'pending' ? 'clock' : 'hand-thumb-up' }}" size="xs" /></span>
                    <div class="pt-1">
                        @if($selectedRequest->status === 'pending')
                            <p class="text-[13px] font-semibold text-slate-900">En espera del compañero</p>
                            <p class="text-[11px] text-slate-500">Aún no hay consentimiento registrado.</p>
                        @else
                            <p class="text-[13px] font-semibold text-slate-900">Aceptado por {{ $dRecEmp?->full_name ?? 'el compañero' }}</p>
                            <p class="text-[11px] text-slate-500">Consentimiento registrado · pendiente de resolución WFM</p>
                        @endif
                    </div>
                </li>
                @foreach($selectedRequest->approvals as $approval)
                    @php $isRevoked = $approval->status === 'revoked'; @endphp
                    <li class="relative flex gap-3">
                        <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border {{ $approval->status === 'approved' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ($isRevoked ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-rose-200 bg-rose-50 text-rose-700') }}"><flux:icon name="{{ $approval->status === 'approved' ? 'check' : ($isRevoked ? 'arrow-uturn-left' : 'x-mark') }}" size="xs" /></span>
                        <div class="pt-1">
                            <p class="text-[13px] font-semibold text-slate-900">{{ $approval->status === 'approved' ? 'Aprobado' : ($isRevoked ? 'Revocado' : 'Rechazado') }} por {{ trim(($approval->approver?->first_name ?? '').' '.($approval->approver?->last_name ?? '')) ?: 'WFM' }}</p>
                            <p class="text-[11px] text-slate-500 tabular-nums">{{ $approval->created_at->format('d/m/Y H:i') }}</p>
                            @if($approval->comment)
                                <p class="mt-1 text-xs italic text-zinc-600 dark:text-slate-400 bg-white dark:bg-zinc-800 p-2 rounded border border-dashed">"{{ $approval->comment }}"</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
            @if($selectedRequest->status === 'rejected' && $selectedRequest->rejection_reason)
                <div class="rounded-[4px] border border-rose-200 bg-rose-50/60 p-2.5 text-xs"><strong>Motivo del rechazo:</strong> {{ $selectedRequest->rejection_reason }}</div>
            @endif
            @if($selectedRequest->status === 'accepted')
                <flux:callout variant="warning" icon="exclamation-triangle">Aprobar aplicará el intercambio en la planificación según las reglas del sistema. Revise los turnos antes de decidir.</flux:callout>
            @endif
            <div class="flex flex-wrap justify-between gap-2 pt-2 border-t dark:border-slate-800">
                <div class="flex gap-2" wire:loading.remove wire:target="confirmDecision,approveSwap,rejectSwap">
                    @can('wfm.swaps.manage')
                        @if($selectedRequest->status === 'accepted')
                            <flux:button wire:click="openDecision({{ $selectedRequest->id }}, 'approve')" variant="primary" size="sm">Aprobar y aplicar…</flux:button>
                            <flux:button wire:click="openDecision({{ $selectedRequest->id }}, 'reject')" variant="subtle" size="sm">Rechazar…</flux:button>
                        @endif
                        @if($this->canRevoke($selectedRequest))
                            <flux:button wire:click="openDecision({{ $selectedRequest->id }}, 'revoke')" variant="danger" size="sm">Revocar intercambio…</flux:button>
                        @endif
                    @endcan
                </div>
                <span class="text-xs text-[#006398] font-medium" wire:loading wire:target="confirmDecision,approveSwap,rejectSwap">Procesando…</span>
                <flux:modal.close><flux:button variant="subtle">Cerrar</flux:button></flux:modal.close>
            </div>
        @endif
    </flux:modal>

    {{-- F. Decisión --}}
    <flux:modal name="swap-decision" class="w-full max-w-md space-y-4">
        <div>
            <flux:heading size="lg">{{ $decisionKind === 'reject' ? 'Rechazar intercambio' : ($decisionKind === 'revoke' ? 'Revocar intercambio aprobado' : 'Aprobar intercambio') }}</flux:heading>
            <flux:subheading>
                @if($decisionKind === 'reject') El motivo es obligatorio y quedará en la trazabilidad.
                @elseif($decisionKind === 'revoke') Se restaurarán los turnos originales y se eliminarán las asignaciones temporales. El motivo es obligatorio.
                @else Se aplicará el intercambio en la planificación según las reglas del sistema. @endif
            </flux:subheading>
        </div>
        <form wire:submit="confirmDecision" class="space-y-4">
            <flux:field>
                <flux:label>{{ $decisionKind === 'approve' ? 'Comentario (opcional)' : ($decisionKind === 'revoke' ? 'Motivo de la revocación' : 'Motivo del rechazo') }}</flux:label>
                <flux:textarea wire:model="decisionComment" placeholder="…" />
                <flux:error name="decisionComment" />
            </flux:field>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="subtle" type="button">Volver</flux:button></flux:modal.close>
                <flux:button type="submit" :variant="$decisionKind === 'approve' ? 'primary' : 'danger'" wire:loading.attr="disabled">
                    <span wire:loading.remove>{{ $decisionKind === 'reject' ? 'Confirmar rechazo' : ($decisionKind === 'revoke' ? 'Confirmar revocación' : 'Confirmar aprobación') }}</span>
                    <span wire:loading>Procesando…</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
