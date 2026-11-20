<div class="space-y-4 flex-1 flex flex-col">
    {{-- A. Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Gestionar Cambios de Turno</flux:heading>
            <flux:subheading>Administra y consulta las solicitudes de intercambio de turnos.</flux:subheading>
            <div class="mt-2">
                <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                    <flux:icon name="calendar-days" size="xs" class="text-[#006398]" />
                    @if(filled($shiftDate))
                        Turnos del {{ $shiftDate }}
                    @elseif(filled($fromDate) || filled($toDate))
                        Solicitados {{ $fromDate ?: '···' }} – {{ $toDate ?: '···' }}
                    @else
                        Todas las fechas
                    @endif
                </span>
            </div>
        </div>
        <flux:button variant="primary" size="sm" icon="plus" wire:click="openCreate">Nuevo Intercambio</flux:button>
    </div>

    @if(session()->has('status'))
        <flux:callout variant="success">{{ session('status') }}</flux:callout>
    @endif

    {{-- B. Indicadores --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-6" aria-label="Indicadores de intercambios">
        <x-wfm.kpi :value="$kpis['total']" label="Total de solicitudes" icon="arrows-right-left" />
        <x-wfm.kpi :value="$kpis['pending']" label="Pendientes de respuesta" icon="clock" color="warning" />
        <x-wfm.kpi :value="$kpis['accepted']" label="Aceptados por par" icon="hand-thumb-up" color="info" />
        <x-wfm.kpi :value="$kpis['approved']" label="Aprobados" icon="check-badge" color="success" />
        <x-wfm.kpi :value="$kpis['rejected']" label="Rechazados" icon="x-circle" color="danger" />
        <x-wfm.kpi :value="$kpis['cancelled']" label="Cancelados" icon="archive-box" />
    </div>

    {{-- Tabs de alcance --}}
    <div class="inline-flex self-start flex-wrap rounded-[4px] border border-slate-200 bg-white p-0.5" role="tablist" aria-label="Alcance de intercambios">
        <button type="button" role="tab" aria-selected="{{ $tab === 'mine' ? 'true' : 'false' }}" wire:click="setTab('mine')"
            class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'mine' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">Mis solicitudes</button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'received' ? 'true' : 'false' }}" wire:click="setTab('received')"
            class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'received' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">Recibidas</button>
        @if($canWfm)
            <button type="button" role="tab" aria-selected="{{ $tab === 'pending' ? 'true' : 'false' }}" wire:click="setTab('pending')"
                class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'pending' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">Por aprobar</button>
            <button type="button" role="tab" aria-selected="{{ $tab === 'all' ? 'true' : 'false' }}" wire:click="setTab('all')"
                class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'all' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">Todas</button>
        @endif
    </div>

    {{-- Filtros --}}
    <flux:card class="p-3 !rounded-md">
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
            <div class="min-w-0 flex-1 sm:basis-64">
                <flux:input wire:model.live.debounce.400ms="search" placeholder="Buscar por colaborador o # solicitud…" icon="magnifying-glass" aria-label="Buscar intercambios" />
            </div>
            <div class="w-full sm:w-44">
                <flux:select wire:model.live="statusFilter" aria-label="Filtrar por estado">
                    <flux:select.option value="">Todos los estados</flux:select.option>
                    <flux:select.option value="pending">Pendiente</flux:select.option>
                    <flux:select.option value="accepted">Aceptado por par</flux:select.option>
                    <flux:select.option value="approved">Aprobado</flux:select.option>
                    <flux:select.option value="rejected">Rechazado</flux:select.option>
                    <flux:select.option value="cancelled">Cancelado</flux:select.option>
                    <flux:select.option value="revoked">Revocado</flux:select>
                </flux:select>
            </div>
            <div class="w-full sm:w-52">
                <flux:select wire:model.live="teamFilter" aria-label="Filtrar por equipo">
                    <flux:select.option value="">Todos los equipos</flux:select.option>
                    @foreach($teams as $team)
                        <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full sm:w-auto">
                <flux:input type="date" wire:model.live="shiftDate" aria-label="Fecha del turno" />
            </div>
            <div class="w-full sm:w-auto">
                <flux:input type="date" wire:model.live="fromDate" aria-label="Solicitados desde" />
            </div>
            <div class="w-full sm:w-auto">
                <flux:input type="date" wire:model.live="toDate" aria-label="Solicitados hasta" />
            </div>
        </div>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-slate-500 tabular-nums" wire:loading.remove wire:target="search,statusFilter,teamFilter,shiftDate,fromDate,toDate,tab">{{ $requests->total() }} resultado(s)</p>
            <p class="text-xs text-[#006398] font-medium" wire:loading wire:target="search,statusFilter,teamFilter,shiftDate,fromDate,toDate,tab">Cargando…</p>
            <div class="flex items-center gap-2">
                <flux:select wire:model.live="sortField" aria-label="Ordenar por" class="w-40">
                    <flux:select.option value="start_date">Por fecha del turno</flux:select.option>
                    <flux:select.option value="created_at">Por fecha de solicitud</flux:select.option>
                </flux:select>
                <flux:button variant="outline" size="sm" wire:click="$set('sortDir', '{{ $sortDir === 'asc' ? 'desc' : 'asc' }}')" icon="{{ $sortDir === 'asc' ? 'arrow-up' : 'arrow-down' }}" aria-label="Cambiar orden" />
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
            </div>
        </div>
    </flux:card>

    {{-- C. Bandeja --}}
    <flux:card class="p-0 overflow-hidden !rounded-md">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left border-collapse">
                <thead>
                    <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Fecha del turno</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Participantes</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Turnos</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Solicitado</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Estado</th>
                        @if($canWfm && in_array($tab, ['pending', 'all'], true))
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Resuelto por</th>
                        @endif
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y dark:divide-slate-800">
                    @forelse($requests as $request)
                        @php
                            $isRequester = (int) $request->requester_id === (int) $currentUserId;
                            $isRecipient = (int) $request->recipient_id === (int) $currentUserId;
                            $isParticipant = $isRequester || $isRecipient;
                            $reqSnap = $request->requester_assignment_snapshot ?? [];
                            $recSnap = $request->recipient_assignment_snapshot ?? [];
                            $variant = match($request->status) {
                                'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'neutral', 'revoked' => 'warning',
                                'accepted' => 'success', default => 'warning'
                            };
                            $statusLabel = match($request->status) {
                                'pending' => 'Pendiente', 'accepted' => 'Aceptado por par', 'approved' => 'Aprobado',
                                'rejected' => 'Rechazado', 'cancelled' => 'Cancelado', 'revoked' => 'Revocado', default => ucfirst($request->status)
                            };
                            $lastApproval = $request->approvals->last();
                        @endphp
                        <tr @class(['hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity', 'border-l-2 !border-l-amber-400' => $request->status === 'pending'])>
                            <td class="py-2 px-4 text-sm font-medium tabular-nums">
                                {{ $request->start_date->format('d M, Y') }}
                                @if($request->end_date && $request->end_date->gt($request->start_date))
                                    <span class="block text-[11px] font-normal text-slate-500">al {{ $request->end_date->format('d M, Y') }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-sm">
                                <span class="font-medium">{{ $request->requester?->employee?->full_name ?? '—' }}</span>
                                <span class="text-slate-400"> ⇄ </span>
                                <span class="font-medium">{{ $request->recipient?->employee?->full_name ?? '—' }}</span>
                                <span class="block text-[11px] text-slate-500">
                                    @if(!$isRecipient && !$isRequester)
                                        {{ $request->requester?->employee?->team?->name ?? '' }}
                                    @elseif($isRequester)
                                        <flux:badge size="xs" variant="subtle">Enviada</flux:badge>
                                    @else
                                        <flux:badge size="xs" variant="subtle">Recibida</flux:badge>
                                    @endif
                                </span>
                            </td>
                            <td class="py-2 px-4 text-xs tabular-nums text-slate-600">
                                @if(!empty($reqSnap['start_time']) && !empty($recSnap['start_time']))
                                    {{ \Illuminate\Support\Carbon::parse($reqSnap['start_time'])->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($reqSnap['end_time'] ?? $reqSnap['start_time'])->format('H:i') }}
                                    ⇄
                                    {{ \Illuminate\Support\Carbon::parse($recSnap['start_time'])->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($recSnap['end_time'] ?? $recSnap['start_time'])->format('H:i') }}
                                @else
                                    <span class="text-slate-400">Ver detalle</span>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-sm text-slate-500 tabular-nums">{{ $request->created_at->format('d M, Y') }}</td>
                            <td class="py-2 px-4"><flux:badge size="sm" :variant="$variant">{{ $statusLabel }}</flux:badge></td>
                            @if($canWfm && in_array($tab, ['pending', 'all'], true))
                                <td class="py-2 px-4 text-sm text-slate-600">{{ $lastApproval ? trim(($lastApproval->approver?->first_name ?? '').' '.($lastApproval->approver?->last_name ?? '')) : '—' }}</td>
                            @endif
                            <td class="py-2 px-4 text-right">
                                <flux:dropdown>
                                    <flux:button variant="subtle" size="sm" icon="ellipsis-horizontal" aria-label="Acciones de la solicitud #{{ $request->id }}" />
                                    <flux:menu>
                                        <flux:menu.item wire:click="showDetails({{ $request->id }})" icon="eye">Ver detalle</flux:menu.item>
                                        @if($request->status === 'pending' && $isRequester)
                                            <flux:menu.item wire:click="cancelSwap({{ $request->id }})" wire:confirm="¿Cancelar esta solicitud?" variant="danger" icon="trash">Cancelar solicitud</flux:menu.item>
                                        @endif
                                        @if($request->status === 'pending' && $isRecipient)
                                            <flux:menu.item wire:click="acceptSwap({{ $request->id }})" wire:confirm="¿Confirmas intercambiar tu turno?" icon="check">Aceptar intercambio</flux:menu.item>
                                            <flux:menu.item wire:click="rejectSwap({{ $request->id }})" wire:confirm="¿Rechazar este intercambio?" variant="danger" icon="x-mark">Rechazar</flux:menu.item>
                                        @endif
                                        @if(in_array($request->status, ['pending', 'accepted'], true) && $canWfm && !$isParticipant)
                                            <flux:menu.item wire:click="openDecision({{ $request->id }}, 'approve')" wire:confirm="¿Aprobar y aplicar este intercambio?" icon="check-circle">Aprobar y aplicar</flux:menu.item>
                                            <flux:menu.item wire:click="openDecision({{ $request->id }}, 'reject')" variant="danger" icon="x-circle">Rechazar con motivo…</flux:menu.item>
                                        @endif
                                        @if($request->status === 'approved' && $canWfm && !$isParticipant && \Illuminate\Support\Carbon::parse($request->start_date)->gt(now()->startOfDay()))
                                            <flux:menu.item wire:click="openDecision({{ $request->id }}, 'revoke')" variant="danger" icon="arrow-uturn-left">Revocar intercambio…</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-0">
                                <div class="flex flex-col items-center justify-center py-10 text-center">
                                    <flux:icon name="arrows-right-left" class="mb-3 size-8 text-slate-300" />
                                    <flux:heading size="sm">Sin intercambios</flux:heading>
                                    <flux:subheading>
                                        @if($tab === 'received') No tienes propuestas por responder.
                                        @elseif($tab === 'pending') No hay intercambios pendientes de aprobación WFM.
                                        @elseif($tab === 'all') No hay intercambios con estos filtros.
                                        @else No has registrado intercambios. Usa Nuevo Intercambio para empezar.
                                        @endif
                                    </flux:subheading>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div class="p-4 border-t dark:border-slate-800">
                {{ $requests->links() }}
            </div>
        @endif
    </flux:card>

    {{-- Detalle + trazabilidad --}}
    <flux:modal name="swap-details" class="w-full max-w-xl space-y-4">
        @if($selectedRequest)
            @php
                $dVariant = match($selectedRequest->status) {
                    'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'neutral', 'revoked' => 'warning',
                    'accepted' => 'success', default => 'warning'
                };
                $dStatus = match($selectedRequest->status) {
                    'pending' => 'Pendiente', 'accepted' => 'Aceptado por par', 'approved' => 'Aprobado',
                    'rejected' => 'Rechazado', 'cancelled' => 'Cancelado', 'revoked' => 'Revocado', default => ucfirst($selectedRequest->status)
                };
                $reqName = $selectedRequest->requester?->employee?->full_name ?? 'Solicitante';
                $recName = $selectedRequest->recipient?->employee?->full_name ?? 'Compañero';
            @endphp
            <div>
                <flux:heading size="lg">Intercambio #{{ $selectedRequest->id }}</flux:heading>
                <flux:subheading>{{ $reqName }} ⇄ {{ $recName }} · {{ $selectedRequest->start_date->format('d M, Y') }}</flux:subheading>
            </div>
            <div class="flex items-center justify-between rounded-[4px] border border-slate-200 bg-slate-50 dark:bg-slate-900 px-3 py-2">
                <span class="text-xs font-bold uppercase text-slate-500">Estado actual</span>
                <flux:badge size="sm" :variant="$dVariant">{{ $dStatus }}</flux:badge>
            </div>
            {{-- Comparativa lado a lado --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="rounded-[4px] border border-[#006398]/25 bg-[#006398]/5 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-[#006398] mb-1">Entrega {{ explode(' ', $reqName)[0] }}</p>
                    @if($requesterShift)
                        <p class="text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($requesterShift->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($requesterShift->end_time)->format('H:i') }}</p>
                        <p class="text-[11px] text-slate-500">{{ $requesterShift->schedule->name ?? '' }}</p>
                    @elseif(!empty($selectedRequest->requester_assignment_snapshot['start_time']))
                        <p class="text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($selectedRequest->requester_assignment_snapshot['start_time'])->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($selectedRequest->requester_assignment_snapshot['end_time'])->format('H:i') }}</p>
                        <p class="text-[11px] text-slate-500">Al solicitarlo</p>
                    @else
                        <p class="text-xs text-slate-400">Sin turno registrado</p>
                    @endif
                </div>
                <div class="rounded-[4px] border border-slate-200 bg-white dark:bg-slate-900 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Entrega {{ explode(' ', $recName)[0] }}</p>
                    @if($recipientShift)
                        <p class="text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($recipientShift->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($recipientShift->end_time)->format('H:i') }}</p>
                        <p class="text-[11px] text-slate-500">{{ $recipientShift->schedule->name ?? '' }}</p>
                    @elseif(!empty($selectedRequest->recipient_assignment_snapshot['start_time']))
                        <p class="text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($selectedRequest->recipient_assignment_snapshot['start_time'])->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($selectedRequest->recipient_assignment_snapshot['end_time'])->format('H:i') }}</p>
                        <p class="text-[11px] text-slate-500">Al solicitarlo</p>
                    @else
                        <p class="text-xs text-slate-400">Sin turno registrado</p>
                    @endif
                </div>
            </div>
            @if($selectedRequest->reason)
                <p class="text-sm p-3 bg-slate-50 dark:bg-slate-900 rounded-md border italic">"{{ $selectedRequest->reason }}"</p>
            @endif
            {{-- Línea de tiempo --}}
            <ol class="space-y-0">
                <li class="relative flex gap-3 pb-4">
                    <span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>
                    <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-[#006398]/30 bg-[#006398]/10 text-[#006398]">
                        <flux:icon name="plus" size="xs" />
                    </span>
                    <div class="pt-1">
                        <p class="text-[13px] font-semibold text-slate-900">Solicitud creada por {{ $reqName }}</p>
                        <p class="text-[11px] text-slate-500 tabular-nums">{{ $selectedRequest->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                </li>
                @if(in_array($selectedRequest->status, ['accepted', 'approved', 'revoked'], true))
                    <li class="relative flex gap-3 {{ in_array($selectedRequest->status, ['approved', 'rejected', 'revoked'], true) ? 'pb-4' : '' }}">
                        @if(in_array($selectedRequest->status, ['approved', 'rejected', 'revoked'], true))<span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>@endif
                        <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-emerald-200 bg-emerald-50 text-emerald-700">
                            <flux:icon name="hand-thumb-up" size="xs" />
                        </span>
                        <div class="pt-1">
                            <p class="text-[13px] font-semibold text-slate-900">Aceptada por {{ $recName }}</p>
                            <p class="text-[11px] text-slate-500">Consentimiento del compañero · pendiente de WFM</p>
                        </div>
                    </li>
                @endif
                @forelse($selectedRequest->approvals as $approval)
                    @php $isRev = (($approval->status ?? '') === 'revoked'); @endphp
                    <li class="relative flex gap-3">
                        <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border {{ $approval->status === 'approved' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ($isRev ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-rose-200 bg-rose-50 text-rose-700') }}">
                            <flux:icon name="{{ $approval->status === 'approved' ? 'check' : ($isRev ? 'arrow-uturn-left' : 'x-mark') }}" size="xs" />
                        </span>
                        <div class="pt-1">
                            <p class="text-[13px] font-semibold text-slate-900">{{ $approval->status === 'approved' ? 'Aprobado' : ($isRev ? 'Revocado' : 'Rechazado') }} por {{ trim(($approval->approver?->first_name ?? '').' '.($approval->approver?->last_name ?? '')) ?: 'WFM' }}</p>
                            <p class="text-[11px] text-slate-500 tabular-nums">{{ $approval->created_at->format('d/m/Y H:i') }}</p>
                            @if($approval->comment)
                                <p class="mt-1 text-xs italic text-zinc-600 dark:text-slate-400 bg-white dark:bg-zinc-800 p-2 rounded border border-dashed">"{{ $approval->comment }}"</p>
                            @endif
                        </div>
                    </li>
                @empty
                    @if($selectedRequest->status === 'cancelled')
                        <li class="relative flex gap-3">
                            <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-slate-500">
                                <flux:icon name="trash" size="xs" />
                            </span>
                            <div class="pt-1">
                                <p class="text-[13px] font-semibold text-slate-900">Cancelada por el solicitante</p>
                                <p class="text-[11px] text-slate-500 tabular-nums">{{ $selectedRequest->updated_at->format('d/m/Y H:i') }}</p>
                            </div>
                        </li>
                    @elseif($selectedRequest->status === 'rejected')
                        <li class="relative flex gap-3">
                            <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-700">
                                <flux:icon name="x-mark" size="xs" />
                            </span>
                            <div class="pt-1">
                                <p class="text-[13px] font-semibold text-slate-900">Rechazada por {{ $recName }}</p>
                                <p class="text-[11px] text-slate-500 tabular-nums">{{ $selectedRequest->updated_at->format('d/m/Y H:i') }}</p>
                            </div>
                        </li>
                    @else
                        <li class="relative flex gap-3">
                            <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-amber-200 bg-amber-50 text-amber-700">
                                <flux:icon name="clock" size="xs" />
                            </span>
                            <div class="pt-1">
                                <p class="text-[13px] font-semibold text-slate-900">En espera de respuesta</p>
                                <p class="text-[11px] text-slate-500">{{ $selectedRequest->status === 'accepted' ? 'Aceptada por el par · pendiente de aprobación WFM.' : 'El compañero aún no responde.' }}</p>
                            </div>
                        </li>
                    @endif
                @endforelse
            </ol>
            <div class="flex flex-wrap justify-between gap-2 pt-2 border-t dark:border-slate-800">
                <div class="flex gap-2">
                    @php
                        $isReq = (int) $selectedRequest->requester_id === (int) $currentUserId;
                        $isRec = (int) $selectedRequest->recipient_id === (int) $currentUserId;
                    @endphp
                    @if($selectedRequest->status === 'pending' && $isReq)
                        <flux:button wire:click="cancelSwap({{ $selectedRequest->id }})" wire:confirm="¿Cancelar esta solicitud?" variant="danger" size="sm">Cancelar solicitud</flux:button>
                    @endif
                    @if($selectedRequest->status === 'pending' && $isRec)
                        <flux:button wire:click="acceptSwap({{ $selectedRequest->id }})" wire:confirm="¿Confirmas intercambiar tu turno?" variant="primary" size="sm">Aceptar</flux:button>
                        <flux:button wire:click="rejectSwap({{ $selectedRequest->id }})" wire:confirm="¿Rechazar este intercambio?" variant="subtle" size="sm">Rechazar</flux:button>
                    @endif
                    @if(in_array($selectedRequest->status, ['pending', 'accepted'], true) && $canWfm && !$isReq && !$isRec)
                        <flux:button wire:click="openDecision({{ $selectedRequest->id }}, 'approve')" wire:confirm="¿Aprobar y aplicar este intercambio?" variant="primary" size="sm">Aprobar y aplicar</flux:button>
                        <flux:button wire:click="openDecision({{ $selectedRequest->id }}, 'reject')" variant="subtle" size="sm">Rechazar…</flux:button>
                    @endif
                    @if($this->canRevoke($selectedRequest) && $canWfm && !$isReq && !$isRec)
                        <flux:button wire:click="openDecision({{ $selectedRequest->id }}, 'revoke')" variant="danger" size="sm">Revocar intercambio…</flux:button>
                    @endif
                </div>
                <flux:modal.close><flux:button variant="subtle">Cerrar</flux:button></flux:modal.close>
            </div>
        @endif
    </flux:modal>

    {{-- Asistente: nuevo intercambio --}}
    <flux:modal name="swap-create" class="w-full max-w-2xl space-y-4">
        <div>
            <flux:heading size="lg">Nuevo intercambio de turno</flux:heading>
            <flux:subheading>Debe ser aceptado por tu compañero y aprobado por WFM para aplicarse.</flux:subheading>
        </div>
        <ol class="flex items-center gap-1 text-[11px] font-semibold" aria-label="Pasos">
            @foreach([1 => 'Fecha', 2 => 'Compañero', 3 => 'Validar', 4 => 'Enviar'] as $n => $label)
                <li class="flex items-center gap-1 {{ $n < 4 ? 'flex-1' : '' }}">
                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full {{ $step >= $n ? 'bg-[#006398] text-white' : 'bg-slate-100 text-slate-500' }} tabular-nums">{{ $n }}</span>
                    <span class="{{ $step >= $n ? 'text-[#006398]' : 'text-slate-400' }} hidden sm:inline">{{ $label }}</span>
                    @if($n < 4)<span class="mx-1 h-px flex-1 bg-slate-200" aria-hidden="true"></span>@endif
                </li>
            @endforeach
        </ol>

        @if($errors->has('general'))
            <flux:callout variant="danger">{{ $errors->first('general') }}</flux:callout>
        @endif

        @if($step === 1)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <flux:field>
                    <flux:label>Fecha inicio</flux:label>
                    <flux:input type="date" wire:model.live="requestedDate" />
                    <flux:error name="requestedDate" />
                </flux:field>
                <flux:field>
                    <flux:label>Fecha fin (opcional)</flux:label>
                    <flux:input type="date" wire:model.live="endDate" />
                </flux:field>
            </div>
            <div class="rounded-[4px] border p-3 {{ $requesterAssignment ? 'border-[#006398]/25 bg-[#006398]/5' : 'border-rose-200 bg-rose-50/50' }}">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Tu turno ese día</p>
                @if($requesterAssignment)
                    <p class="text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($requesterAssignment->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($requesterAssignment->end_time)->format('H:i') }} · {{ $requesterAssignment->schedule->name }}</p>
                @else
                    <p class="text-xs text-rose-700">No tienes turno asignado en la fecha seleccionada.</p>
                @endif
            </div>
        @endif

        @if($step === 2)
            @php $peers = $this->peersForCreate(); @endphp
            <flux:field>
                <flux:label>Compañero</flux:label>
                <flux:select wire:model.live="recipientId" placeholder="Selecciona un compañero…">
                    @foreach($peers as $peer)
                        <flux:select.option value="{{ $peer->id }}">{{ $peer->first_name }} {{ $peer->last_name }} ({{ $peer->team->name ?? 'Sin equipo' }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="recipientId" />
                <flux:description>
                    @if(!$requesterAssignment) Debes tener turno asignado para ver compañeros.
                    @elseif($peers->isEmpty()) Nadie con tu cargo tiene un turno distinto ese día.
                    @else Compañeros con tu cargo y turno distinto ese día. @endif
                </flux:description>
            </flux:field>
            @if($recipientAssignment)
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Turno del compañero</p>
                    <p class="text-sm font-bold tabular-nums">{{ \Illuminate\Support\Carbon::parse($recipientAssignment->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($recipientAssignment->end_time)->format('H:i') }} · {{ $recipientAssignment->schedule->name }}</p>
                </div>
            @endif
        @endif

        @if($step === 3)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="rounded-[4px] border border-[#006398]/25 bg-[#006398]/5 p-3">
                    <p class="text-[10px] font-bold uppercase text-[#006398] mb-1">Tú entregas</p>
                    <p class="text-sm font-bold tabular-nums">{{ $requesterAssignment ? \Illuminate\Support\Carbon::parse($requesterAssignment->start_time)->format('H:i').' – '.\Illuminate\Support\Carbon::parse($requesterAssignment->end_time)->format('H:i') : '—' }}</p>
                </div>
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase text-slate-500 mb-1">Tú recibes</p>
                    <p class="text-sm font-bold tabular-nums">{{ $recipientAssignment ? \Illuminate\Support\Carbon::parse($recipientAssignment->start_time)->format('H:i').' – '.\Illuminate\Support\Carbon::parse($recipientAssignment->end_time)->format('H:i') : '—' }}</p>
                </div>
            </div>
            <ul class="space-y-1.5">
                @foreach($this->conditionChecks() as $check)
                    <li class="flex items-start gap-2 rounded-[4px] border px-2.5 py-2 text-xs {{ $check['level'] === 'ok' ? 'border-emerald-200 bg-emerald-50/60' : 'border-rose-200 bg-rose-50/60' }}">
                        <flux:icon name="{{ $check['level'] === 'ok' ? 'check-circle' : 'x-circle' }}" size="xs" class="mt-0.5 shrink-0 {{ $check['level'] === 'ok' ? 'text-emerald-600' : 'text-rose-600' }}" />
                        <span><strong>{{ $check['label'] }}:</strong> {{ $check['level'] === 'ok' ? 'cumple.' : $check['message'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if($step === 4)
            <flux:field>
                <flux:label>Motivo (opcional)</flux:label>
                <flux:textarea wire:model="reason" placeholder="Describe brevemente el motivo del cambio…" />
            </flux:field>
            <div class="rounded-[4px] border border-slate-200 bg-slate-50 dark:bg-slate-900 p-3 text-sm space-y-1">
                <p><strong>Período:</strong> <span class="tabular-nums">{{ $requestedDate }}@if($endDate && $endDate !== $requestedDate) – {{ $endDate }}@endif</span></p>
                <p><strong>Con:</strong> {{ $recipientAssignment ? $this->peersForCreate()->firstWhere('id', $recipientId)?->first_name.' '.$this->peersForCreate()->firstWhere('id', $recipientId)?->last_name : '—' }}</p>
                <p class="text-xs text-slate-500">Al enviar, tu compañero deberá aceptar y luego WFM aprobará para aplicarlo.</p>
            </div>
        @endif

        <div class="flex justify-between gap-2 pt-2 border-t dark:border-slate-700">
            <div class="flex gap-2">
                @if($step > 1)
                    <flux:button variant="outline" size="sm" wire:click="goStep({{ $step - 1 }})">Atrás</flux:button>
                @else
                    <flux:modal.close><flux:button variant="subtle" size="sm" type="button">Cancelar</flux:button></flux:modal.close>
                @endif
            </div>
            @if($step < 4)
                <flux:button variant="primary" size="sm" wire:click="goStep({{ $step + 1 }})">Siguiente</flux:button>
            @else
                <flux:button variant="primary" size="sm" wire:click="submitCreate">Enviar solicitud</flux:button>
            @endif
        </div>
    </flux:modal>

    {{-- Aprobar / rechazar WFM --}}
    <flux:modal name="swap-decision" class="w-full max-w-md space-y-4">
        <div>
            <flux:heading size="lg">{{ $decisionKind === 'reject' ? 'Rechazar intercambio' : ($decisionKind === 'revoke' ? 'Revocar intercambio aprobado' : 'Aprobar intercambio') }}</flux:heading>
            <flux:subheading>
                @if($decisionKind === 'reject') El motivo quedará en la trazabilidad y se notificará a ambos.
                @elseif($decisionKind === 'revoke') Se restaurarán los turnos originales y se eliminarán las asignaciones temporales. El motivo es obligatorio.
                @else Al aprobar, el intercambio se aplica a la programación. @endif
            </flux:subheading>
        </div>
        <form wire:submit="confirmDecision" class="space-y-4">
            <flux:field>
                <flux:label>{{ $decisionKind === 'approve' ? 'Comentario (opcional)' : ($decisionKind === 'revoke' ? 'Motivo de la revocación' : 'Motivo del rechazo') }}</flux:label>
                <flux:textarea wire:model="decisionComment" placeholder="{{ $decisionKind === 'approve' ? 'Comentario…' : ($decisionKind === 'revoke' ? 'Explica por qué se revoca…' : 'Explica por qué se rechaza…') }}" />
                <flux:error name="decisionComment" />
            </flux:field>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="subtle" type="button">Volver</flux:button></flux:modal.close>
                <flux:button type="submit" :variant="$decisionKind === 'approve' ? 'primary' : 'danger'">
                    {{ $decisionKind === 'reject' ? 'Confirmar rechazo' : ($decisionKind === 'revoke' ? 'Confirmar revocación' : 'Confirmar aprobación') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
