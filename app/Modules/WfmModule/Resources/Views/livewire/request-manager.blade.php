<div class="space-y-4 flex-1 flex flex-col">
    {{-- Encabezado global --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Solicitudes y Aprobaciones</flux:heading>
            <flux:subheading>Revisa solicitudes, gestiona aprobaciones y consulta el estado de los procesos de tu equipo.</flux:subheading>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <span class="inline-flex items-center gap-1 rounded-[4px] border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-600">Ámbito: {{ $canGlobal ? 'Global' : ($canReview ? 'Equipos a cargo' : 'Personal') }}</span>
                @if(filled($fromDate) || filled($toDate))
                    <span class="inline-flex items-center gap-1 rounded-[4px] border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-600 tabular-nums">{{ $fromDate ?: '···' }} – {{ $toDate ?: '···' }}</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Indicadores de contexto --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-4" aria-label="Contexto de solicitudes">
        <x-wfm.kpi :value="$counts['pending']" label="Pendientes de atención" :comparison="$counts['tasks'] . ' tareas asignadas'" icon="inbox" color="warning" />
        <x-wfm.kpi :value="$counts['tasks']" label="Aprobaciones asignadas" icon="hand-thumb-up" color="info" />
        <x-wfm.kpi :value="$counts['resolved']" label="Resueltas (período)" icon="check-badge" color="success" />
        <x-wfm.kpi :value="$counts['following']" label="En seguimiento" icon="clock" />
    </div>

    {{-- Navegación interna --}}
    <div class="inline-flex self-start rounded-[4px] border border-slate-200 bg-white p-0.5" role="tablist" aria-label="Secciones del manager">
        @foreach(['pendientes' => 'Pendientes', 'solicitudes' => 'Solicitudes', 'resumen' => 'Resumen y análisis'] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')"
                class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === $key ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($tab === 'pendientes')
        {{-- Filtros --}}
        <flux:card class="p-3 !rounded-md">
            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="min-w-0 flex-1 sm:basis-64">
                    <flux:input wire:model.live.debounce.400ms="search" placeholder="Buscar por colaborador o #…" icon="magnifying-glass" aria-label="Buscar pendientes" />
                </div>
                <div class="w-full sm:w-44">
                    <flux:select wire:model.live="typeFilter" aria-label="Tipo de solicitud">
                        <flux:select.option value="">Permisos y tareas</flux:select.option>
                        <flux:select.option value="leave">Permisos</flux:select.option>
                        <flux:select.option value="workflow">Tareas de flujo</flux:select.option>
                    </flux:select>
                </div>
                <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="fromDate" aria-label="Desde" /></div>
                <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="toDate" aria-label="Hasta" /></div>
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
            </div>
            <p class="mt-2 text-xs text-slate-500 tabular-nums" wire:loading.remove wire:target="search,typeFilter,fromDate,toDate,tab">{{ $pendientes->total() }} por resolver</p>
            <p class="mt-2 text-xs text-[#006398] font-medium" wire:loading wire:target="search,typeFilter,fromDate,toDate,tab">Cargando…</p>
        </flux:card>

        {{-- Bandeja de trabajo --}}
        <flux:card class="p-0 overflow-hidden !rounded-md">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left border-collapse">
                    <thead>
                        <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tipo</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Solicitante</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Detalle</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Antigüedad</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Etapa</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-slate-800">
                        @forelse($pendientes as $item)
                            <tr class="border-l-2 !border-l-amber-400 hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity">
                                <td class="py-2 px-4"><flux:badge size="sm" :color="$item['kind'] === 'leave' ? 'blue' : 'violet'">{{ $item['type'] }}</flux:badge></td>
                                <td class="py-2 px-4 text-sm">
                                    <span class="font-medium">{{ $item['employee'] }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ $item['team'] }}</span>
                                </td>
                                <td class="py-2 px-4 text-sm text-slate-600">{{ $item['detail'] }}</td>
                                <td class="py-2 px-4 text-xs text-slate-500 tabular-nums" title="{{ $item['requested_at']->format('d/m/Y H:i') }}">{{ $item['requested_at']->diffForHumans() }}</td>
                                <td class="py-2 px-4 text-xs text-slate-500">{{ $item['stage'] }}</td>
                                <td class="py-2 px-4 text-right">
                                    <flux:dropdown>
                                        <flux:button variant="subtle" size="sm" icon="ellipsis-horizontal" aria-label="Acciones" />
                                        <flux:menu>
                                            <flux:menu.item wire:click="showDetail('{{ $item['kind'] }}', {{ $item['id'] }})" icon="eye">Ver detalle</flux:menu.item>
                                            <flux:menu.item wire:click="openDecision('{{ $item['kind'] }}', {{ $item['id'] }}, 'approve')" wire:confirm="¿Confirmas la aprobación?" icon="check-circle">Aprobar</flux:menu.item>
                                            <flux:menu.item wire:click="openDecision('{{ $item['kind'] }}', {{ $item['id'] }}, 'reject')" variant="danger" icon="x-circle">Rechazar con motivo…</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-0">
                                <div class="flex flex-col items-center justify-center py-10 text-center">
                                    <flux:icon name="inbox" class="mb-3 size-8 text-slate-300" />
                                    <flux:heading size="sm">Sin pendientes</flux:heading>
                                    <flux:subheading>No tienes aprobaciones por resolver.</flux:subheading>
                                </div>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($pendientes->hasPages())
                <div class="p-4 border-t dark:border-slate-800">{{ $pendientes->links() }}</div>
            @endif
        </flux:card>
    @endif

    @if($tab === 'solicitudes')
        <flux:card class="p-3 !rounded-md">
            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="min-w-0 flex-1 sm:basis-64">
                    <flux:input wire:model.live.debounce.400ms="search" placeholder="Buscar por colaborador o #…" icon="magnifying-glass" aria-label="Buscar solicitudes" />
                </div>
                <div class="w-full sm:w-44">
                    <flux:select wire:model.live="typeFilter" aria-label="Categoría">
                        <flux:select.option value="">Permisos e intercambios</flux:select.option>
                        <flux:select.option value="leave">Permisos y ausencias</flux:select.option>
                        <flux:select.option value="swap">Intercambios de turno</flux:select.option>
                    </flux:select>
                </div>
                <div class="w-full sm:w-44">
                    <flux:select wire:model.live="statusFilter" aria-label="Estado">
                        <flux:select.option value="">Todos los estados</flux:select.option>
                        <flux:select.option value="pending">Pendiente</flux:select.option>
                        <flux:select.option value="accepted">Aceptado</flux:select.option>
                        <flux:select.option value="approved">Aprobado</flux:select.option>
                        <flux:select.option value="rejected">Rechazado</flux:select.option>
                        <flux:select.option value="cancelled">Cancelado</flux:select.option>
                    </flux:select>
                </div>
                <div class="w-full sm:w-44">
                    <flux:select wire:model.live="teamFilter" aria-label="Equipo">
                        <flux:select.option value="">Todos los equipos</flux:select.option>
                        @foreach($teams as $team)
                            <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
            </div>
            <p class="mt-2 text-xs text-slate-500 tabular-nums">{{ $solicitudes->total() }} solicitud(es) · consulta de seguimiento, las decisiones se toman en Pendientes</p>
        </flux:card>

        <flux:card class="p-0 overflow-hidden !rounded-md">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left border-collapse">
                    <thead>
                        <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">#</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Colaborador</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tipo</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Período afectado</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Estado</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Actualizado</th>
                            <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-slate-800">
                        @forelse($solicitudes as $item)
                            @php
                                $variant = match($item['status']) {
                                    'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'neutral',
                                    'accepted' => 'success', default => 'warning'
                                };
                                $statusLabel = match($item['status']) {
                                    'pending' => 'Pendiente', 'accepted' => 'Aceptado', 'approved' => 'Aprobado',
                                    'rejected' => 'Rechazado', 'cancelled' => 'Cancelado', default => ucfirst($item['status'])
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity">
                                <td class="py-2 px-4 text-xs font-mono text-slate-500 tabular-nums">{{ $item['id'] }}</td>
                                <td class="py-2 px-4 text-sm"><span class="font-medium">{{ $item['employee'] }}</span><span class="block text-[11px] text-slate-500">{{ $item['team'] }}</span></td>
                                <td class="py-2 px-4"><flux:badge size="sm" :color="$item['kind'] === 'leave' ? 'blue' : 'violet'">{{ $item['type'] }}</flux:badge></td>
                                <td class="py-2 px-4 text-sm text-slate-600">{{ $item['detail'] }}</td>
                                <td class="py-2 px-4"><flux:badge size="sm" :variant="$variant">{{ $statusLabel }}</flux:badge></td>
                                <td class="py-2 px-4 text-xs text-slate-500 tabular-nums">{{ $item['updated_at']->format('d/m/Y') }}</td>
                                <td class="py-2 px-4 text-right">
                                    <flux:button variant="subtle" size="sm" icon="eye" wire:click="showDetail('{{ $item['kind'] }}', {{ $item['id'] }})" aria-label="Ver detalle" />
                                    <a href="{{ route($item['route']) }}" wire:navigate class="text-[11px] font-semibold text-[#006398] hover:underline">Abrir gestión</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-0">
                                <div class="flex flex-col items-center justify-center py-10 text-center">
                                    <flux:icon name="clipboard-document-list" class="mb-3 size-8 text-slate-300" />
                                    <flux:heading size="sm">Sin solicitudes</flux:heading>
                                    <flux:subheading>No hay solicitudes en tu ámbito con estos filtros.</flux:subheading>
                                </div>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($solicitudes->hasPages())
                <div class="p-4 border-t dark:border-slate-800">{{ $solicitudes->links() }}</div>
            @endif
        </flux:card>
    @endif

    @if($tab === 'resumen')
        <flux:card class="p-3 !rounded-md">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="fromDate" aria-label="Desde" /></div>
                <div class="w-full sm:w-auto"><flux:input type="date" wire:model.live="toDate" aria-label="Hasta" /></div>
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
                <span class="text-[11px] text-slate-500">{{ $canGlobal ? 'Alcance global (reports.requests)' : 'Alcance: tu ámbito autorizado' }}</span>
            </div>
        </flux:card>

        @php
            $s = $summary;
            $resPct = $s['total'] > 0 ? round(($s['resolved'] / $s['total']) * 100, 1) : 0;
            $leaveTotal = array_sum($s['leaveByStatus']->toArray());
            $swapTotal = array_sum($s['swapByStatus']->toArray());
        @endphp
        <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-6" aria-label="Resultados de aprobación">
            <x-wfm.kpi :value="$s['total']" label="Total solicitudes" icon="clipboard-document-list" />
            <x-wfm.kpi :value="$s['resolved']" label="Resueltas" :comparison="$resPct . '% de resolución'" icon="check-badge" color="success" />
            <x-wfm.kpi :value="$s['pending']" label="Pendientes" icon="clock" color="warning" />
            <x-wfm.kpi :value="$s['avgHours'] !== null ? $s['avgHours'] . 'h' : '—'" label="Tiempo medio resolución" comparison="creación → resolución" icon="clock" />
            <x-wfm.kpi :value="$s['ageBuckets']['mas_3_dias']" label="Pendientes +3 días" icon="exclamation-triangle" :color="$s['ageBuckets']['mas_3_dias'] > 0 ? 'danger' : 'default'" />
            <x-wfm.kpi :value="$leaveTotal . ' / ' . $swapTotal" label="Permisos / Intercambios" icon="arrows-right-left" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-wfm.section title="Solicitudes por tipo de permiso" class="h-full">
                @forelse($s['byType'] as $row)
                    @php $pct = $leaveTotal > 0 ? round(($row['total'] / $leaveTotal) * 100, 1) : 0; @endphp
                    <div class="flex items-center gap-2 py-1.5 text-xs">
                        <span class="w-36 shrink-0 font-medium text-slate-700 truncate">{{ ucfirst($row['type']) }}</span>
                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full rounded-full bg-[#006398]" style="width: {{ $pct }}%"></div></div>
                        <span class="font-mono w-10 text-right tabular-nums">{{ $row['total'] }}</span>
                        <span class="text-slate-400 w-12 text-right tabular-nums">{{ $pct }}%</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Sin datos en el período.</p>
                @endforelse
            </x-wfm.section>
            <x-wfm.section title="Solicitudes por estado" class="h-full">
                @php
                    $states = ['pending' => ['Pendientes', 'bg-amber-400'], 'accepted' => ['Aceptados', 'bg-emerald-400'], 'approved' => ['Aprobados', 'bg-emerald-600'], 'rejected' => ['Rechazados', 'bg-rose-500'], 'cancelled' => ['Cancelados', 'bg-slate-300']];
                    $stateTotal = max($s['total'], 1);
                @endphp
                @foreach($states as $key => [$label, $color])
                    @php
                        $count = ((int) ($s['leaveByStatus'][$key] ?? 0)) + ((int) ($s['swapByStatus'][$key] ?? 0));
                        $pct = round(($count / $stateTotal) * 100, 1);
                    @endphp
                    <div class="flex items-center gap-2 py-1.5 text-xs">
                        <span class="w-36 shrink-0 font-medium text-slate-700">{{ $label }}</span>
                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full rounded-full {{ $color }}" style="width: {{ $pct }}%"></div></div>
                        <span class="font-mono w-10 text-right tabular-nums">{{ $count }}</span>
                        <span class="text-slate-400 w-12 text-right tabular-nums">{{ $pct }}%</span>
                    </div>
                @endforeach
            </x-wfm.section>
        </div>

        @if(!empty($s['byTeam']))
            <x-wfm.section title="Distribución por equipo">
                @foreach($s['byTeam'] as $row)
                    @php $pct = $s['total'] > 0 ? round(($row['total'] / $s['total']) * 100, 1) : 0; @endphp
                    <div class="flex items-center gap-2 py-1.5 text-xs">
                        <span class="w-36 shrink-0 font-medium text-slate-700 truncate">{{ $row['team'] }}</span>
                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full rounded-full bg-[#006398]" style="width: {{ $pct }}%"></div></div>
                        <span class="font-mono w-10 text-right tabular-nums">{{ $row['total'] }}</span>
                        <span class="text-slate-400 w-12 text-right tabular-nums">{{ $pct }}%</span>
                    </div>
                @endforeach
            </x-wfm.section>
        @endif
    @endif

    {{-- Detalle y trazabilidad --}}
    <flux:modal name="request-details" class="w-full max-w-lg space-y-4">
        @if(!empty($selectedItem))
            <div>
                <flux:heading size="lg">{{ $selectedItem['title'] }}</flux:heading>
                <flux:subheading>{{ $selectedItem['employee'] }} · {{ $selectedItem['team'] }}</flux:subheading>
            </div>
            <div class="p-3 bg-slate-50 dark:bg-slate-900 rounded-md border space-y-1.5 text-sm">
                <div class="flex justify-between items-center mb-1">
                    <span class="text-xs font-bold text-slate-500 uppercase">Resumen</span>
                    <flux:badge size="xs" variant="{{ in_array($selectedItem['status'], ['approved', 'accepted']) ? 'success' : ($selectedItem['status'] === 'rejected' ? 'danger' : ($selectedItem['status'] === 'cancelled' ? 'neutral' : 'warning')) }}">{{ ucfirst($selectedItem['status']) }}</flux:badge>
                </div>
                <p><strong>Período:</strong> <span class="tabular-nums">{{ $selectedItem['period'] }}</span></p>
                @if(!empty($selectedItem['extra'] ?? null))<p><strong>Turnos:</strong> <span class="tabular-nums">{{ $selectedItem['extra'] }}</span></p>@endif
                @if(!empty($selectedItem['reason']))<p><strong>Motivo:</strong> {{ $selectedItem['reason'] }}</p>@endif
                <p class="text-xs text-slate-500"><strong>Creada:</strong> <span class="tabular-nums">{{ $selectedItem['created_at']->format('d/m/Y H:i') }}</span></p>
            </div>
            <ol class="space-y-0">
                @foreach($selectedItem['timeline'] as $i => $ev)
                    <li class="relative flex gap-3 {{ $loop->last ? '' : 'pb-4' }}">
                        @if(!$loop->last)<span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>@endif
                        <span class="z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500">
                            <flux:icon name="{{ $i === 0 ? 'plus' : 'check' }}" size="xs" />
                        </span>
                        <div class="pt-1">
                            <p class="text-[13px] font-semibold text-slate-900">{{ $ev['label'] }} · {{ $ev['by'] }}</p>
                            <p class="text-[11px] text-slate-500 tabular-nums">{{ \Carbon\Carbon::parse($ev['at'])->format('d/m/Y H:i') }}</p>
                            @if(!empty($ev['comment'] ?? null))
                                <p class="mt-1 text-xs italic text-zinc-600 bg-white border border-dashed p-2 rounded">"{{ $ev['comment'] }}"</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
            @if($selectedItem['status'] === 'pending' && in_array($selectedItem['kind'], ['leave', 'workflow'], true) && ($selectedItem['kind'] === 'workflow' || $canReview))
                <div class="flex justify-end gap-2 pt-2 border-t dark:border-slate-700">
                    <flux:button wire:click="openDecisionFromDetail('reject')" variant="danger" icon="x-circle">Revocar</flux:button>
                    <flux:button wire:click="openDecisionFromDetail('approve')" variant="primary" icon="check-circle">Aprobar</flux:button>
                </div>
            @endif
            <div class="flex justify-end"><flux:modal.close><flux:button variant="subtle">Cerrar</flux:button></flux:modal.close></div>
        @endif
    </flux:modal>

    {{-- Resolver decisión --}}
    <flux:modal name="request-decision" class="w-full max-w-md space-y-4">
        <div>
            <flux:heading size="lg">{{ $decisionAction === 'reject' ? 'Rechazar' : 'Aprobar' }} {{ $decisionKind === 'workflow' ? 'tarea' : 'permiso' }}</flux:heading>
            <flux:subheading>
                @if($decisionAction === 'reject') El motivo es obligatorio y quedará en la trazabilidad.
                @else Puedes agregar un comentario opcional. @endif
            </flux:subheading>
        </div>
        <form wire:submit="confirmDecision" class="space-y-4">
            <flux:field>
                <flux:label>{{ $decisionAction === 'reject' ? 'Motivo' : 'Comentario (opcional)' }}</flux:label>
                <flux:textarea wire:model="decisionComment" placeholder="…" />
                <flux:error name="decisionComment" />
            </flux:field>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="subtle" type="button">Volver</flux:button></flux:modal.close>
                <flux:button type="submit" :variant="$decisionAction === 'reject' ? 'danger' : 'primary'">
                    {{ $decisionAction === 'reject' ? 'Confirmar rechazo' : 'Confirmar aprobación' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
