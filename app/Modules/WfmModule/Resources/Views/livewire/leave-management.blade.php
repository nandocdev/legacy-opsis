<div class="space-y-4 flex-1 flex flex-col">
    {{-- A. Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Gestionar Permisos</flux:heading>
            <flux:subheading>Administra y consulta las solicitudes de permisos y ausencias.</flux:subheading>
            <div class="mt-2">
                <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                    <flux:icon name="calendar-days" size="xs" class="text-[#006398]" />
                    @if(filled($fromDate) || filled($toDate))
                        {{ $fromDate ?: '···' }} – {{ $toDate ?: '···' }}
                    @else
                        Todas las fechas
                    @endif
                </span>
            </div>
        </div>
        <flux:button variant="primary" size="sm" icon="plus" wire:click="openCreate">Nueva Solicitud</flux:button>
    </div>

    @if(session()->has('status'))
        <flux:callout variant="success">{{ session('status') }}</flux:callout>
    @endif

    {{-- B. Indicadores --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-5" aria-label="Indicadores de solicitudes">
        <x-wfm.kpi :value="$kpis['total']" :label="$tab === 'mine' ? 'Mis solicitudes' : ($tab === 'pending' ? 'Por aprobar' : 'En mi ámbito')" icon="clipboard-document-list" />
        <x-wfm.kpi :value="$kpis['pending']" label="Pendientes de aprobación" icon="clock" color="warning" />
        <x-wfm.kpi :value="$kpis['approved']" label="Aprobadas" icon="check-badge" color="success" />
        <x-wfm.kpi :value="$kpis['rejected']" label="Rechazadas" icon="x-circle" color="danger" />
        <x-wfm.kpi :value="$kpis['cancelled']" label="Canceladas" icon="archive-box" />
    </div>

    {{-- Tabs de alcance --}}
    <div class="inline-flex self-start rounded-[4px] border border-slate-200 bg-white p-0.5" role="tablist" aria-label="Alcance de solicitudes">
        <button type="button" role="tab" aria-selected="{{ $tab === 'mine' ? 'true' : 'false' }}" wire:click="setTab('mine')"
            class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'mine' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Mis solicitudes
        </button>
        @if($canManage)
            <button type="button" role="tab" aria-selected="{{ $tab === 'pending' ? 'true' : 'false' }}" wire:click="setTab('pending')"
                class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'pending' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                Por aprobar
                @if($kpis['pending'] > 0 && $tab !== 'pending')
                    <span class="ml-1 rounded-full bg-amber-100 px-1.5 text-[10px] font-bold text-amber-800 tabular-nums">{{ $kpis['total'] > 0 ? $kpis['pending'] : 0 }}</span>
                @endif
            </button>
            <button type="button" role="tab" aria-selected="{{ $tab === 'all' ? 'true' : 'false' }}" wire:click="setTab('all')"
                class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === 'all' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                Todas las autorizadas
            </button>
        @endif
    </div>

    {{-- Filtros --}}
    <flux:card class="p-3 !rounded-md">
        <div class="grid grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-6">
            <div class="col-span-2">
                <flux:input wire:model.live.debounce.400ms="search" placeholder="Buscar por colaborador o # solicitud…" icon="magnifying-glass" aria-label="Buscar solicitudes" />
            </div>
            <flux:select wire:model.live="statusFilter" aria-label="Filtrar por estado">
                <flux:select.option value="">Todos los estados</flux:select.option>
                <flux:select.option value="pending">Pendiente</flux:select.option>
                <flux:select.option value="approved">Aprobada</flux:select.option>
                <flux:select.option value="rejected">Rechazada</flux:select.option>
                <flux:select.option value="cancelled">Cancelada</flux:select.option>
            </flux:select>
            <flux:select wire:model.live="typeFilter" aria-label="Filtrar por tipo">
                <flux:select.option value="">Todos los tipos</flux:select.option>
                <flux:select.option value="cuatrimestral">Cuatrimestral</flux:select.option>
                <flux:select.option value="compensatory">Compensatorio</flux:select.option>
            </flux:select>
            <flux:input type="date" wire:model.live="fromDate" aria-label="Desde" />
            <flux:input type="date" wire:model.live="toDate" aria-label="Hasta" />
        </div>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-slate-500 tabular-nums" wire:loading.remove wire:target="search,statusFilter,typeFilter,fromDate,toDate,tab">
                {{ $leaves->total() }} resultado(s)
            </p>
            <p class="text-xs text-[#006398] font-medium" wire:loading wire:target="search,statusFilter,typeFilter,fromDate,toDate,tab">Cargando…</p>
            <div class="flex items-center gap-2">
                <flux:select wire:model.live="sortField" aria-label="Ordenar por" class="w-36">
                    <flux:select.option value="start_time">Por fecha permiso</flux:select.option>
                    <flux:select.option value="created_at">Por fecha solicitud</flux:select.option>
                    <flux:select.option value="minutes">Por duración</flux:select.option>
                </flux:select>
                <flux:button variant="outline" size="sm" wire:click="$set('sortDir', '{{ $sortDir === 'asc' ? 'desc' : 'asc' }}')" icon="{{ $sortDir === 'asc' ? 'arrow-up' : 'arrow-down' }}" aria-label="Cambiar orden" />
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
            </div>
        </div>
    </flux:card>

    {{-- C. Bandeja --}}
    <flux:card class="p-0 overflow-hidden !rounded-md">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] text-left border-collapse">
                <thead>
                    <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                        @if($tab !== 'mine')
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Colaborador</th>
                        @endif
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tipo</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Período</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Duración</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Solicitado</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Estado</th>
                        @if($tab !== 'mine')
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Resuelto por</th>
                        @endif
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y dark:divide-slate-800">
                    @forelse($leaves as $leave)
                        @php
                            $typeLabel = match($leave->type) {
                                'cuatrimestral' => 'Cuatrimestral',
                                'compensatory', 'compensatorio' => 'Compensatorio',
                                'vacation', 'vacaciones' => 'Vacaciones',
                                'enfermedad_no_profesional' => 'Enfermedad',
                                'duelo' => 'Duelo', 'matrimonio' => 'Matrimonio',
                                'paternidad' => 'Paternidad', 'cita_medica' => 'Cita médica',
                                'citacion' => 'Citación', 'gremial' => 'Gremial',
                                'extraordinaria' => 'Extraordinaria', 'estudio' => 'Estudio',
                                'tesis' => 'Tesis',
                                default => ucfirst($leave->type)
                            };
                            $variant = match($leave->status) {
                                'approved' => 'success',
                                'rejected' => 'danger',
                                'cancelled' => 'neutral',
                                default => 'warning'
                            };
                            $statusLabel = match($leave->status) {
                                'pending' => 'Pendiente',
                                'approved' => 'Aprobado',
                                'rejected' => 'Rechazado',
                                'cancelled' => 'Cancelado',
                                default => ucfirst($leave->status)
                            };
                            $isOwn = (int) $leave->employee_id === (int) $ownId;
                            $lastApproval = $leave->approvals->last();
                        @endphp
                        <tr @class(['hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity', 'border-l-2 !border-l-amber-400' => $leave->status === 'pending'])>
                            @if($tab !== 'mine')
                                <td class="py-2 px-4 text-sm font-medium">
                                    {{ $leave->employee?->full_name ?? '—' }}
                                    <span class="block text-[11px] font-normal text-slate-500">{{ $leave->employee?->team?->name ?? '' }}</span>
                                </td>
                            @endif
                            <td class="py-2 px-4 text-sm">{{ $typeLabel }}</td>
                            <td class="py-2 px-4 text-sm tabular-nums">
                                {{ $leave->start_time->format('d M, Y H:i') }}
                                <span class="block text-[11px] text-slate-500">al {{ $leave->end_time->format('d M, Y H:i') }}</span>
                            </td>
                            <td class="py-2 px-4 text-sm text-slate-600 tabular-nums">{{ round($leave->minutes / 60, 1) }}h</td>
                            <td class="py-2 px-4 text-sm text-slate-500 tabular-nums">{{ $leave->created_at->format('d M, Y') }}</td>
                            <td class="py-2 px-4"><flux:badge size="sm" :variant="$variant">{{ $statusLabel }}</flux:badge></td>
                            @if($tab !== 'mine')
                                <td class="py-2 px-4 text-sm text-slate-600">
                                    {{ $lastApproval ? trim(($lastApproval->approver?->first_name ?? '').' '.($lastApproval->approver?->last_name ?? '')) : '—' }}
                                </td>
                            @endif
                            <td class="py-2 px-4 text-right">
                                <flux:dropdown>
                                    <flux:button variant="subtle" size="sm" icon="ellipsis-horizontal" aria-label="Acciones de la solicitud #{{ $leave->id }}" />
                                    <flux:menu>
                                        <flux:menu.item wire:click="showDetails({{ $leave->id }})" icon="eye">Ver detalle</flux:menu.item>
                                        <flux:menu.item wire:click="downloadPdf({{ $leave->id }})" icon="arrow-down-tray">Descargar PDF</flux:menu.item>
                                        @if($leave->status === 'pending' && $isOwn)
                                            <flux:menu.item wire:click="cancelLeave({{ $leave->id }})" wire:confirm="¿Estás seguro de cancelar esta solicitud?" variant="danger" icon="trash">Cancelar solicitud</flux:menu.item>
                                        @endif
                                        @if($leave->status === 'pending' && $canManage && !$isOwn)
                                            <flux:menu.item wire:click="openDecision({{ $leave->id }}, 'approve')" wire:confirm="¿Aprobar esta solicitud?" icon="check-circle">Aprobar</flux:menu.item>
                                            <flux:menu.item wire:click="openDecision({{ $leave->id }}, 'reject')" variant="danger" icon="x-circle">Rechazar con motivo…</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <div class="flex flex-col items-center justify-center py-10 text-center">
                                    <flux:icon name="clipboard-document-list" class="mb-3 size-8 text-slate-300" />
                                    <flux:heading size="sm">Sin solicitudes</flux:heading>
                                    <flux:subheading>
                                        @if($tab === 'pending') No tienes solicitudes pendientes por resolver.
                                        @elseif($tab === 'all') No hay solicitudes en tu ámbito con estos filtros.
                                        @else No has registrado solicitudes. Usa Nueva Solicitud para empezar.
                                        @endif
                                    </flux:subheading>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($leaves->hasPages())
            <div class="p-4 border-t dark:border-slate-800">
                {{ $leaves->links() }}
            </div>
        @endif
    </flux:card>

    {{-- Detalle + trazabilidad --}}
    <flux:modal name="leave-details" class="w-full max-w-lg space-y-4">
        @if($selectedLeave)
            @php
                $dVariant = match($selectedLeave->status) {
                    'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'neutral', default => 'warning'
                };
                $dStatus = match($selectedLeave->status) {
                    'pending' => 'Pendiente', 'approved' => 'Aprobado', 'rejected' => 'Rechazado', 'cancelled' => 'Cancelado', default => ucfirst($selectedLeave->status)
                };
            @endphp
            <div>
                <flux:heading size="lg">Solicitud #{{ $selectedLeave->id }}</flux:heading>
                <flux:subheading>Permiso {{ ucfirst($selectedLeave->type) }} · {{ $selectedLeave->employee?->full_name }}</flux:subheading>
            </div>
            <div class="p-3 bg-slate-50 dark:bg-slate-900 rounded-md border space-y-1.5 text-sm">
                <div class="flex justify-between items-center mb-1">
                    <span class="text-xs font-bold text-slate-500 uppercase">Resumen</span>
                    <flux:badge size="xs" :variant="$dVariant">{{ $dStatus }}</flux:badge>
                </div>
                <p><strong>Período:</strong> <span class="tabular-nums">{{ $selectedLeave->start_time->format('d/m/Y H:i') }} – {{ $selectedLeave->end_time->format('d/m/Y H:i') }}</span></p>
                <p><strong>Duración:</strong> <span class="tabular-nums">{{ round($selectedLeave->minutes / 60, 1) }} horas</span></p>
                <p><strong>Motivo:</strong> {{ $selectedLeave->reason }}</p>
                <p class="text-xs text-slate-500"><strong>Creada:</strong> <span class="tabular-nums">{{ $selectedLeave->created_at->format('d/m/Y H:i') }}</span> · <strong>Actualizada:</strong> <span class="tabular-nums">{{ $selectedLeave->updated_at->format('d/m/Y H:i') }}</span></p>
            </div>
            {{-- Línea de tiempo del ciclo de vida --}}
            <ol class="space-y-0">
                <li class="relative flex gap-3 pb-4">
                    <span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>
                    <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-[#006398]/30 bg-[#006398]/10 text-[#006398]">
                        <flux:icon name="plus" size="xs" />
                    </span>
                    <div class="pt-1">
                        <p class="text-[13px] font-semibold text-slate-900">Solicitud creada</p>
                        <p class="text-[11px] text-slate-500 tabular-nums">{{ $selectedLeave->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                </li>
                @forelse($selectedLeave->approvals as $approval)
                    <li class="relative flex gap-3 {{ $loop->last ? '' : 'pb-4' }}">
                        @if(!$loop->last)<span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>@endif
                        <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border {{ $approval->status === 'approved' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' }}">
                            <flux:icon name="{{ $approval->status === 'approved' ? 'check' : 'x-mark' }}" size="xs" />
                        </span>
                        <div class="pt-1">
                            <p class="text-[13px] font-semibold text-slate-900">{{ $approval->status === 'approved' ? 'Aprobada' : 'Rechazada' }} por {{ trim(($approval->approver?->first_name ?? '').' '.($approval->approver?->last_name ?? '')) }}</p>
                            <p class="text-[11px] text-slate-500 tabular-nums">{{ $approval->created_at->format('d/m/Y H:i') }}</p>
                            @if($approval->comment)
                                <p class="mt-1 text-xs italic text-zinc-600 dark:text-slate-400 bg-white dark:bg-zinc-800 p-2 rounded border border-dashed">"{{ $approval->comment }}"</p>
                            @endif
                        </div>
                    </li>
                @empty
                    @if($selectedLeave->status === 'cancelled')
                        <li class="relative flex gap-3">
                            <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-slate-500">
                                <flux:icon name="trash" size="xs" />
                            </span>
                            <div class="pt-1">
                                <p class="text-[13px] font-semibold text-slate-900">Cancelada por el solicitante</p>
                                <p class="text-[11px] text-slate-500 tabular-nums">{{ $selectedLeave->updated_at->format('d/m/Y H:i') }}</p>
                            </div>
                        </li>
                    @else
                        <li class="relative flex gap-3">
                            <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-amber-200 bg-amber-50 text-amber-700">
                                <flux:icon name="clock" size="xs" />
                            </span>
                            <div class="pt-1">
                                <p class="text-[13px] font-semibold text-slate-900">En espera de revisión</p>
                                <p class="text-[11px] text-slate-500">El responsable aún no registra una decisión.</p>
                            </div>
                        </li>
                    @endif
                @endforelse
            </ol>
            <div class="flex justify-end gap-2 pt-2">
                <flux:button variant="outline" size="sm" wire:click="downloadPdf({{ $selectedLeave->id }})" icon="arrow-down-tray">PDF</flux:button>
                <flux:modal.close><flux:button variant="subtle">Cerrar</flux:button></flux:modal.close>
            </div>
        @endif
    </flux:modal>

    {{-- Crear solicitud --}}
    <flux:modal name="leave-create" class="w-full max-w-2xl space-y-4">
        <div>
            <flux:heading size="lg">Nueva solicitud de permiso</flux:heading>
            <flux:subheading>Se enviará a tu jefe inmediato para su revisión.</flux:subheading>
        </div>
        @if($form->type === 'cuatrimestral')
            <div class="grid grid-cols-2 gap-2">
                <flux:card class="flex flex-col items-center justify-center p-3 text-center !rounded-md">
                    <span class="text-[10px] text-slate-500 uppercase font-bold mb-1">Saldo disponible</span>
                    <span class="text-2xl font-black text-[#006398] tabular-nums">{{ round($availableMinutes / 60, 1) }}h</span>
                    <span class="text-[10px] text-slate-400">de 8.0h totales</span>
                </flux:card>
                <flux:card class="flex flex-col items-center justify-center p-3 text-center !rounded-md">
                    <span class="text-[10px] text-slate-500 uppercase font-bold mb-1">Restante tras solicitud</span>
                    <span class="text-2xl font-black tabular-nums {{ $this->remainingAfterRequest() < 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $this->remainingAfterRequest() > 9000 ? '—' : round($this->remainingAfterRequest() / 60, 1).'h' }}</span>
                    <span class="text-[10px] text-slate-400">según fecha y horario</span>
                </flux:card>
            </div>
        @endif
        @if($showConfirmation)
            <flux:callout variant="warning" icon="question-mark-circle">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-sm font-medium">{{ $this->confirmationMessage() }}</span>
                    <div class="flex gap-2 shrink-0">
                        <flux:button wire:click="submitCreate" variant="primary" type="button">Confirmar</flux:button>
                        <flux:button wire:click="cancelSubmission" variant="subtle" type="button">Cancelar</flux:button>
                    </div>
                </div>
            </flux:callout>
        @endif
        <form wire:submit="requestConfirmation" class="space-y-4">
            @php $remaining = $this->remainingAfterRequest(); @endphp
            @if($form->type === 'cuatrimestral' && $remaining < 0)
                <flux:callout variant="danger" icon="exclamation-triangle">
                    La solicitud excede el saldo disponible de {{ round($availableMinutes / 60, 1) }} horas. Reduce la duración o elige otra fecha.
                </flux:callout>
            @elseif($errors->has('general'))
                <flux:callout variant="danger">{{ $errors->first('general') }}</flux:callout>
            @endif
            <flux:field>
                <flux:label>Tipo de permiso</flux:label>
                <flux:select wire:model.live="form.type">
                    <flux:select.option value="cuatrimestral">Permiso Cuatrimestral (8h)</flux:select.option>
                    <flux:select.option value="compensatorio">Permiso Compensatorio</flux:select.option>
                    <flux:select.option value="vacaciones">Vacaciones (RIP)</flux:select.option>
                    <flux:select.option value="enfermedad_no_profesional">Enfermedad no profesional</flux:select.option>
                    <flux:select.option value="duelo">Duelo</flux:select.option>
                    <flux:select.option value="matrimonio">Matrimonio</flux:select.option>
                    <flux:select.option value="paternidad">Paternidad</flux:select.option>
                    <flux:select.option value="cita_medica">Cita médica / Citación</flux:select.option>
                    <flux:select.option value="gremial">Permiso gremial</flux:select.option>
                    <flux:select.option value="extraordinaria">Licencia extraordinaria</flux:select.option>
                    <flux:select.option value="estudio">Licencia por estudio / Tesis</flux:select.option>
                </flux:select>
                <flux:error name="form.type" />
            </flux:field>
            <flux:field>
                <flux:label>Fecha del permiso</flux:label>
                <flux:input type="date" wire:model.live="form.date" />
                <flux:error name="form.date" />
            </flux:field>
            <div class="flex items-center gap-4 py-1">
                <flux:checkbox wire:model.live="form.isFullDay" label="Permiso por jornada completa" />
            </div>
            @if(!$form->isFullDay)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <flux:field>
                        <flux:label>Hora inicio</flux:label>
                        <flux:input type="time" wire:model="form.startTime" />
                        <flux:error name="form.startTime" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Hora fin</flux:label>
                        <flux:input type="time" wire:model="form.endTime" />
                        <flux:error name="form.endTime" />
                    </flux:field>
                </div>
            @endif
            <flux:field>
                <flux:label>Motivo</flux:label>
                <flux:textarea wire:model="form.reason" placeholder="Justifica brevemente tu solicitud (mínimo 10 caracteres)…" />
                <flux:error name="form.reason" />
            </flux:field>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-2 border-t dark:border-slate-700">
                <flux:button type="submit" variant="primary">Enviar solicitud</flux:button>
                <flux:modal.close><flux:button variant="subtle" type="button">Cancelar</flux:button></flux:modal.close>
            </div>
        </form>
        @php
            $ripArticles = match ($form->type) {
                'cuatrimestral' => 'Art. 18 — Permiso de jefe hasta 8h cada 4 meses.',
                'compensatorio', 'compensatory' => 'Arts. 96-100 — Tiempo extraordinario y compensatorio.',
                'vacaciones', 'vacation' => 'Arts. 42-44 — Vacaciones: inicio hábil día 1/16, fracciones ≥7 días, aviso ≥30 días.',
                'enfermedad_no_profesional' => 'Arts. 14.1, 16, 55 — Enfermedad no profesional: fondo 1 día/24 trabajados, tope 15/año.',
                'duelo' => 'Art. 14.4-6 — Duelo: 5/3/1 días hábiles según parentesco.',
                'matrimonio' => 'Art. 14.7 — Matrimonio: 5 días hábiles por una vez, aviso 15 días hábiles.',
                'paternidad' => 'Art. 14.8 — Paternidad: 3 días hábiles.',
                'cita_medica' => 'Arts. 17, 20 — Citas médicas y citaciones: constancia al reincorporarse.',
                'gremial' => 'Art. 19 — Permiso gremial: preaviso 5 días hábiles + constancia.',
                'extraordinaria' => 'Art. 65 — Extraordinaria: hasta 30 días, tras agotar vacaciones y compensatorio.',
                'estudio', 'tesis' => 'Arts. 62-63 — Estudio/Tesis: preaviso 30 días; tesis 30 días + título en 6 meses.',
                default => 'Reglamento Interno de Personal CSS (Res. 58,568-2026-J.D.).',
            };
        @endphp
        <flux:callout variant="secondary">
            <flux:heading>Base normativa</flux:heading>
            {{ $ripArticles }}
        </flux:callout>
    </flux:modal>

    {{-- Aprobar / rechazar --}}
    <flux:modal name="leave-decision" class="w-full max-w-md space-y-4">
        <div>
            <flux:heading size="lg">{{ $decisionKind === 'reject' ? 'Rechazar solicitud' : 'Aprobar solicitud' }}</flux:heading>
            <flux:subheading>
                @if($decisionKind === 'reject') Indica el motivo del rechazo. Quedará registrado en la trazabilidad.
                @else Puedes agregar un comentario opcional a la aprobación. @endif
            </flux:heading>
        </div>
        <form wire:submit="confirmDecision" class="space-y-4">
            <flux:field>
                <flux:label>{{ $decisionKind === 'reject' ? 'Motivo del rechazo' : 'Comentario (opcional)' }}</flux:label>
                <flux:textarea wire:model="decisionComment" placeholder="{{ $decisionKind === 'reject' ? 'Explica por qué se rechaza…' : 'Comentario para el colaborador…' }}" />
                <flux:error name="decisionComment" />
            </flux:field>
            @if($errors->has('general'))
                <flux:callout variant="danger">{{ $errors->first('general') }}</flux:callout>
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="subtle" type="button">Volver</flux:button></flux:modal.close>
                <flux:button type="submit" :variant="$decisionKind === 'reject' ? 'danger' : 'primary'">
                    {{ $decisionKind === 'reject' ? 'Confirmar rechazo' : 'Confirmar aprobación' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
