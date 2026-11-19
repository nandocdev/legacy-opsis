<div class="space-y-4 flex-1 flex flex-col">
    {{-- A. Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Excepciones de horario</flux:heading>
            <flux:subheading>Administra y consulta las alteraciones que afectan la planificación de las jornadas.</flux:subheading>
            <div class="mt-2">
                <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                    <flux:icon name="calendar-days" size="xs" class="text-[#006398]" />
                    {{ $dateFrom }} – {{ $dateTo }}
                </span>
            </div>
        </div>
        <flux:button wire:click="create" variant="primary" size="sm" icon="plus">Registrar excepción</flux:button>
    </div>

    {{-- B. Indicadores --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-5" aria-label="Indicadores de excepciones">
        <x-wfm.kpi :value="$kpis['total']" label="Total en el período" icon="clipboard-document-list" />
        <x-wfm.kpi :value="$kpis['active']" label="Activas hoy" icon="check-badge" color="success" />
        <x-wfm.kpi :value="$kpis['employees']" label="Colaboradores afectados" icon="users" color="info" />
        <x-wfm.kpi :value="$kpis['full_day']" label="Jornada completa" icon="calendar" />
        <x-wfm.kpi :value="$kpis['partial']" label="Parciales" icon="clock" color="warning" />
    </div>

    {{-- C. Filtros --}}
    <flux:card class="p-3 !rounded-md">
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
            <div class="min-w-0 flex-1 sm:basis-56">
                <flux:input wire:model.live.debounce.400ms="search" placeholder="Nombre o usuario…" icon="magnifying-glass" aria-label="Buscar colaborador" />
            </div>
            <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="dateFrom" aria-label="Desde" /></div>
            <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="dateTo" aria-label="Hasta" /></div>
            <div class="w-full sm:w-52">
                <flux:select wire:model.live="reasonFilter" aria-label="Motivo">
                    <flux:select.option value="">Todos los motivos</flux:select.option>
                    @foreach($reasons as $reason)
                        <flux:select.option value="{{ $reason->id }}">{{ $reason->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full sm:w-44">
                <flux:select wire:model.live="originFilter" aria-label="Origen">
                    <flux:select.option value="">Todos los orígenes</flux:select.option>
                    <flux:select.option value="manual">Manual</flux:select.option>
                    <flux:select.option value="linked">Vinculada a solicitud</flux:select.option>
                </flux:select>
            </div>
            <div class="w-full sm:w-48">
                <flux:select wire:model.live="teamFilter" aria-label="Equipo">
                    <flux:select.option value="">Todos los equipos</flux:select.option>
                    @foreach($managedTeams as $team)
                        <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="flex items-center gap-2">
                <flux:checkbox wire:model.live="statusFilter" value="active" label="Activas" />
                <flux:checkbox wire:model.live="statusFilter" value="pending" label="Pendientes" />
                <flux:checkbox wire:model.live="statusFilter" value="completed" label="Completadas" />
            </div>
            <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
        </div>
        <p class="mt-2 text-xs text-slate-500 tabular-nums" wire:loading.remove>{{ $exceptions->total() }} resultado(s)</p>
        <p class="mt-2 text-xs text-[#006398] font-medium" wire:loading>Cargando…</p>
    </flux:card>

    {{-- D. Listado --}}
    <flux:card class="p-0 overflow-hidden !rounded-md">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Colaborador</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Fecha</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Horario afectado</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Motivo</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Origen</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Afectación</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y dark:divide-slate-800">
                    @forelse($exceptions as $exception)
                        @php
                            $start = \Carbon\Carbon::parse($exception->start_at);
                            $end = \Carbon\Carbon::parse($exception->end_at);
                            $today = $now->copy()->startOfDay();
                            $isActive = $start->lte($today) && $end->gte($today);
                            $isPending = $start->gt($today);
                            $isLinked = ! empty($exception->origin_type);
                            $durMin = $start->diffInMinutes($end);
                            $durLabel = $exception->is_full_day ? 'Jornada completa' : (intdiv($durMin, 60) . 'h ' . str_pad((string) ($durMin % 60), 2, '0', STR_PAD_LEFT) . 'm');
                            $statusLabel = $isActive ? 'Activa' : ($isPending ? 'Pendiente' : 'Completada');
                            $statusColor = $isActive ? 'emerald' : ($isPending ? 'amber' : 'slate');
                        @endphp
                        <tr @class(['hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity', 'border-l-2 !border-l-emerald-400' => $isActive])>
                            <td class="py-2 px-4">
                                <div class="flex items-center gap-2">
                                    <flux:avatar initials="{{ $exception->employee->initials }}" size="xs" />
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium truncate">{{ $exception->employee->full_name }}</p>
                                        <p class="text-[10px] text-slate-500">{{ $exception->employee->username }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2 px-4 text-xs tabular-nums">
                                {{ $start->format('d M, Y') }}
                                @if(!$start->isSameDay($end))
                                    <span class="block text-[10px] text-slate-500">al {{ $end->format('d M, Y') }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-xs tabular-nums">
                                @if($exception->is_full_day)
                                    <flux:badge size="sm" variant="subtle">Jornada completa</flux:badge>
                                @else
                                    {{ $start->format('H:i') }} – {{ $end->format('H:i') }}
                                @endif
                            </td>
                            <td class="py-2 px-4">
                                <flux:badge size="sm" class="font-bold" style="background-color: {{ $exception->reason?->color ?? '#94a3b8' }}20; color: {{ $exception->reason?->color ?? '#94a3b8' }}; border: 1px solid {{ $exception->reason?->color ?? '#94a3b8' }}40;">
                                    {{ $exception->reason?->name ?? 'N/A' }}
                                </flux:badge>
                            </td>
                            <td class="py-2 px-4">
                                @if($isLinked)
                                    <flux:badge size="sm" color="violet">Vinculada</flux:badge>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Permiso #{{ $exception->origin_id }}</p>
                                @else
                                    <flux:badge size="sm" variant="subtle">Manual</flux:badge>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-xs text-slate-600 tabular-nums">{{ $durLabel }}</td>
                            <td class="py-2 px-4 text-right">
                                <flux:dropdown>
                                    <flux:button variant="subtle" size="sm" icon="ellipsis-horizontal" aria-label="Acciones" />
                                    <flux:menu>
                                        <flux:menu.item wire:click="showDetail({{ $exception->id }})" icon="eye">Ver detalle y afectación</flux:menu.item>
                                        @if(!$isLinked)
                                            <flux:menu.item wire:click="edit({{ $exception->id }})" icon="pencil-square">Editar</flux:menu.item>
                                            @if(!in_array($exception->reason?->short_code ?? '', ['T.I.', 'T.J.', 'V.', 'L.', 'S.D', 'R']))
                                                <flux:menu.item wire:click="openF1Preview({{ $exception->id }})" icon="document-text">Vista previa F1</flux:menu.item>
                                            @endif
                                            <flux:menu.separator />
                                            <flux:menu.item wire:click="delete({{ $exception->id }})" wire:confirm="¿Eliminar la excepción de {{ $exception->employee->full_name }} ({{ $start->format('d/m/Y') }})? Esto modificará la resolución de su horario." variant="danger" icon="trash">Eliminar</flux:menu.item>
                                        @else
                                            <flux:menu.item href="{{ route('schedules.leave-management') }}" wire:navigate icon="arrow-top-right-on-square">Ir a la solicitud #{{ $exception->origin_id }}</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-0">
                            <div class="flex flex-col items-center justify-center py-10 text-center">
                                <flux:icon name="calendar-days" class="mb-3 size-8 text-slate-300" />
                                <flux:heading size="sm">Sin excepciones</flux:heading>
                                <flux:subheading>No se encontraron excepciones con los filtros actuales.</flux:subheading>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($exceptions->hasPages())
            <div class="p-4 border-t dark:border-slate-800">{{ $exceptions->links() }}</div>
        @endif
    </flux:card>

    {{-- Detalle + afectación --}}
    <flux:modal name="exception-details" class="w-full max-w-2xl space-y-4">
        @if($detailException)
            @php
                $dStart = \Carbon\Carbon::parse($detailException->start_at);
                $dEnd = \Carbon\Carbon::parse($detailException->end_at);
                $dLinked = ! empty($detailException->origin_type);
                $winStart = 5 * 60; $winEnd = 23 * 60; $winSpan = $winEnd - $winStart;
                $pos = function ($h, $m) use ($winStart, $winSpan) { return max(0, min(100, ((($h * 60 + $m) - $winStart) / $winSpan) * 100)); };
                $sH = $dStart->hour; $sM = $dStart->minute; $eH = $dEnd->hour; $eM = $dEnd->minute;
                $exL = $pos($sH, $sM); $exW = max(2, $pos($eH, $eM) - $exL);
                $shL = null; $shW = null;
                if ($detailAssignment) {
                    try {
                        $aS = \Carbon\Carbon::parse($detailAssignment->start_time); $aE = \Carbon\Carbon::parse($detailAssignment->end_time);
                        $shL = $pos($aS->hour, $aS->minute); $shW = max(2, $pos($aE->hour, $aE->minute) - $shL);
                    } catch (\Throwable $th) {}
                }
            @endphp
            <div>
                <flux:heading size="lg">Excepción #{{ $detailException->id }}</flux:heading>
                <flux:subheading>{{ $detailException->employee?->full_name }} · {{ $detailException->employee?->team?->name ?? '—' }}</flux:subheading>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <flux:badge size="sm" class="font-bold" style="background-color: {{ $detailException->reason?->color ?? '#94a3b8' }}20; color: {{ $detailException->reason?->color ?? '#94a3b8' }}; border: 1px solid {{ $detailException->reason?->color ?? '#94a3b8' }}40;">{{ $detailException->reason?->name ?? 'N/A' }}</flux:badge>
                @if($dLinked)
                    <flux:badge size="sm" color="violet">Vinculada a permiso #{{ $detailException->origin_id }}</flux:badge>
                @else
                    <flux:badge size="sm" variant="subtle">Registro manual</flux:badge>
                @endif
                @if($detailException->is_full_day)
                    <flux:badge size="sm" variant="subtle">Jornada completa</flux:badge>
                @endif
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Período afectado</p>
                    <p class="font-bold tabular-nums">{{ $dStart->format('d/m/Y H:i') }} – {{ $dEnd->format('d/m/Y H:i') }}</p>
                    @if($detailException->remarks)<p class="mt-1 text-xs italic text-slate-600">"{{ $detailException->remarks }}"</p>@endif
                </div>
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Registro</p>
                    <p class="text-xs">Por: {{ $detailException->creator?->name ?? '—' }}</p>
                    <p class="text-xs tabular-nums">El {{ $detailException->created_at->format('d/m/Y H:i') }}</p>
                </div>
            </div>
            @if($dLinked)
                <flux:callout variant="warning" icon="exclamation-triangle">
                    Esta excepción fue sincronizada desde un permiso aprobado. Su administración depende de la solicitud #{{ $detailException->origin_id }}.
                    <a href="{{ route('schedules.leave-management') }}" wire:navigate class="font-semibold underline">Ir a Gestionar Permisos</a>
                </flux:callout>
            @endif
            {{-- Comparación de jornada --}}
            <div class="rounded-[4px] border border-slate-200 p-3">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-2">Comparación de jornada (informativa)</p>
                @if($detailAssignment)
                    <div class="overflow-x-auto pb-1">
                        <div class="min-w-[480px]">
                            <div class="flex justify-between text-[10px] font-semibold text-slate-500 tabular-nums"><span>05:00</span><span>09:00</span><span>13:00</span><span>17:00</span><span>21:00</span><span>23:00</span></div>
                            <div class="mt-1 space-y-1.5">
                                <div>
                                    <p class="text-[10px] font-semibold text-[#006398] mb-0.5">Horario original · {{ \Carbon\Carbon::parse($detailAssignment->start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($detailAssignment->end_time)->format('H:i') }}</p>
                                    <div class="relative h-5 rounded-[4px] border border-slate-200" style="background-color: #eff4ff;">
                                        <div class="absolute inset-y-1 rounded-[3px] bg-[#006398]/80" style="left: {{ $shL }}%; width: {{ $shW }}%;"></div>
                                    </div>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold text-orange-700 mb-0.5">Excepción · {{ $dStart->format('H:i') }} – {{ $dEnd->format('H:i') }}</p>
                                    <div class="relative h-5 rounded-[4px] border border-slate-200" style="background-color: #eff4ff;">
                                        <div class="absolute inset-y-1 rounded-[3px] bg-orange-400" style="left: {{ $exL }}%; width: {{ $exW }}%;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500">La resolución oficial del horario la calcula el motor de planificación; esta vista es solo informativa.</p>
                @else
                    <p class="text-xs text-slate-500">Sin turno programado ese día: la excepción cubre un día libre o sin programación.</p>
                @endif
                @if($detailIntraday && $detailIntraday->isNotEmpty())
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-wide text-slate-500">Actividades que coinciden</p>
                    <ul class="mt-1 space-y-1 text-xs">
                        @foreach($detailIntraday as $ia)
                            <li class="flex justify-between gap-2"><span>{{ $ia->activityType->name }}</span><span class="tabular-nums text-slate-500">{{ $ia->getRangeStart()?->format('H:i') ?? '—' }} – {{ $ia->getRangeEnd()?->format('H:i') ?? '—' }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="flex justify-end gap-2">
                @if(!$dLinked)
                    <flux:button variant="outline" size="sm" wire:click="edit({{ $detailException->id }})" icon="pencil-square">Editar</flux:button>
                @endif
                <flux:modal.close><flux:button variant="subtle">Cerrar</flux:button></flux:modal.close>
            </div>
        @endif
    </flux:modal>

    {{-- Crear / editar --}}
    <flux:modal wire:model="showCreateModal" class="w-full max-w-lg">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $selectedExceptionId ? 'Editar excepción' : 'Nueva excepción' }}</flux:heading>
                <flux:subheading>Defina el colaborador, el período y el motivo.</flux:subheading>
            </div>
            <form wire:submit="save" class="space-y-4">
                <flux:field>
<flux:label>Colaborador</flux:label>
                    <flux:select wire:model.live="form.employee_id" filterable placeholder="Seleccione…">
                        <flux:select.option value="">Seleccione un empleado…</flux:select.option>
                        @foreach($employees as $emp)
                            <flux:select.option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->username }})</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.employee_id" />
                </flux:field>
                @if($previewAssignment)
                    <div class="rounded-[4px] border border-[#006398]/25 bg-[#006398]/5 p-2.5 text-xs">
                        Turno ese día: <strong class="tabular-nums">{{ \Carbon\Carbon::parse($previewAssignment->start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($previewAssignment->end_time)->format('H:i') }}</strong> · {{ $previewAssignment->schedule->name ?? '' }}
                    </div>
                @elseif(!empty($form->employee_id) && !empty($form->start_at))
                    <p class="text-xs text-slate-500">Sin turno programado ese día (día libre o sin planificación).</p>
                @endif
                <flux:field>
<flux:label>Motivo</flux:label>
                    <flux:select wire:model="form.absence_reason_code_id" placeholder="Seleccione…">
                        <flux:select.option value="">Seleccione un motivo…</flux:select.option>
                        @foreach($reasons as $reason)
                            <flux:select.option value="{{ $reason->id }}">{{ $reason->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.absence_reason_code_id" />
                </flux:field>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <flux:field>
<flux:label>Inicio</flux:label>
                        <flux:input wire:model.live="form.start_at" type="datetime-local" />
                        <flux:error name="form.start_at" />
                    </flux:field>
                    <flux:field>
<flux:label>Fin</flux:label>
                        <flux:input wire:model="form.end_at" type="datetime-local" />
                        <flux:error name="form.end_at" />
                    </flux:field>
                </div>
                <flux:checkbox wire:model.live="form.is_full_day" label="Cubre día completo" />
                <flux:field>
<flux:label>Observaciones</flux:label>
                    <flux:textarea wire:model="form.remarks" placeholder="Detalles adicionales…" />
                    <flux:error name="form.remarks" />
                </flux:field>
                <flux:callout variant="secondary" icon="information-circle">
                    El sistema registra la excepción tal como se define aquí. La validación de solapamientos con otros registros está pendiente de revisión en el backend.
                </flux:callout>
                <div class="flex justify-end gap-3">
                    <flux:button variant="ghost" wire:click="$set('showCreateModal', false)" type="button">Cancelar</flux:button>
                    <flux:button type="submit" variant="primary" icon="check">{{ $selectedExceptionId ? 'Actualizar excepción' : 'Guardar excepción' }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    {{-- F1 (existente, intacto en comportamiento) --}}
    <flux:modal wire:model="showF1Preview" class="w-full max-w-4xl" scrollable>
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">Formulario F1 — Justificación de Inasistencia</flux:heading>
                <flux:subheading>Revise y edite los campos antes de generar el PDF.</flux:subheading>
            </div>
            @php $d = $f1Data; @endphp
            <div class="border border-slate-200 dark:border-zinc-700 rounded-lg p-4 bg-white text-xs space-y-3 font-sans">
                <div class="text-right">Fecha: <span class="border-b border-black inline-block min-w-[120px] px-1">{{ now()->format('d/m/Y') }}</span></div>
                <table class="w-full border-collapse border border-black text-xs">
                    <tr>
                        <td class="border border-black px-2 py-1 w-[18%]">Cantidad de días</td>
                        <td class="border border-black px-2 py-1 w-[12%]"><input type="number" wire:model="f1Data.absence_total_days" class="w-full border-0 p-0 text-xs" /></td>
                        <td class="border border-black px-2 py-1 w-[22%]">Nombre del funcionario</td>
                        <td class="border border-black px-2 py-1" colspan="3"><input type="text" wire:model="f1Data.employee_name" class="w-full border-0 p-0 text-xs font-medium" /></td>
                    </tr>
                    <tr>
                        <td class="border border-black px-2 py-1">Cargo</td>
                        <td class="border border-black px-2 py-1" colspan="2"><input type="text" wire:model="f1Data.employee_position" class="w-full border-0 p-0 text-xs" /></td>
                        <td class="border border-black px-2 py-1">No. Empleado</td>
                        <td class="border border-black px-2 py-1"><input type="text" wire:model="f1Data.employee_number" class="w-full border-0 p-0 text-xs" /></td>
                        <td class="border border-black px-2 py-1">C.I.P.</td>
                    </tr>
                    <tr>
                        <td class="border border-black px-2 py-1">Salario</td>
                        <td class="border border-black px-2 py-1"><input type="number" wire:model="f1Data.base_salary" class="w-full border-0 p-0 text-xs" step="0.01" /></td>
                        <td class="border border-black px-2 py-1">Sobresueldo</td>
                        <td class="border border-black px-2 py-1"><input type="number" wire:model="f1Data.salary_supplement" class="w-full border-0 p-0 text-xs" step="0.01" /></td>
                        <td class="border border-black px-2 py-1"></td>
                        <td class="border border-black px-2 py-1"></td>
                    </tr>
                </table>
                <table class="w-full border-collapse border border-black text-xs">
                    <tr>
                        <td class="border border-black px-2 py-1" colspan="2">La ausencia es Justificada</td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]">Sí</td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]"><input type="radio" wire:model="f1Data.is_justified" value="1" /></td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]">No</td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]"><input type="radio" wire:model="f1Data.is_justified" value="0" /></td>
                    </tr>
                </table>
                <table class="w-full border-collapse border border-black text-xs">
                    <tr>
                        <td class="border border-black px-2 py-1 text-center w-[8%]"><input type="radio" wire:model="f1Data.reason_type" value="comun" /></td>
                        <td class="border border-black px-2 py-1 w-[15%]">Común</td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]"><input type="radio" wire:model="f1Data.reason_type" value="riesgos" /></td>
                        <td class="border border-black px-2 py-1 w-[15%]">Riesgos Prof.</td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]"><input type="radio" wire:model="f1Data.reason_type" value="duelo" /></td>
                        <td class="border border-black px-2 py-1 w-[10%]">Duelo</td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]"><input type="radio" wire:model="f1Data.reason_type" value="nacimiento" /></td>
                        <td class="border border-black px-2 py-1 w-[12%]">Nacimiento</td>
                        <td class="border border-black px-2 py-1 text-center w-[8%]"><input type="radio" wire:model="f1Data.reason_type" value="otro" /></td>
                        <td class="border border-black px-2 py-1">Otro</td>
                    </tr>
                </table>
                <table class="w-full border-collapse border border-black text-xs">
                    <tr>
                        <td class="border border-black px-2 py-1 w-[18%]">Certificado Médico</td>
                        <td class="border border-black px-2 py-1 w-[10%] text-center">Sí <input type="radio" wire:model="f1Data.medical_certificate_attached" value="1" /> No <input type="radio" wire:model="f1Data.medical_certificate_attached" value="0" /></td>
                        <td class="border border-black px-2 py-1 w-[18%]">Sustentadores</td>
                        <td class="border border-black px-2 py-1 text-center">Sí <input type="radio" wire:model="f1Data.has_witnesses" value="1" /> No <input type="radio" wire:model="f1Data.has_witnesses" value="0" /></td>
                        <td class="border border-black px-2 py-1 w-[15%]">Jefe Depto.</td>
                        <td class="border border-black px-2 py-1"><input type="text" wire:model="f1Data.department_head_name" class="w-full border-0 p-0 text-xs" /></td>
                        <td class="border border-black px-2 py-1 w-[12%]">Unidad Ejec.</td>
                        <td class="border border-black px-2 py-1"><input type="text" wire:model="f1Data.executive_unit" class="w-full border-0 p-0 text-xs" /></td>
                    </tr>
                </table>
                <div>
                    <strong>Observaciones:</strong>
                    <textarea wire:model="f1Data.observations" rows="2" class="w-full border border-black rounded px-2 py-1 text-xs mt-1"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2 border-t border-slate-200 dark:border-zinc-700">
                <flux:button variant="ghost" wire:click="$set('showF1Preview', false)">Cancelar</flux:button>
                <flux:button wire:click="generateF1" variant="primary" icon="arrow-down-tray">Generar PDF</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
