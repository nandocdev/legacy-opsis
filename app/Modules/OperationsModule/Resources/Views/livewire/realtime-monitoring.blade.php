<div @if(!$paused) wire:poll.10s @endif class="space-y-4 flex-1 flex flex-col">
    {{-- Encabezado --}}
    <div data-tour="realtime-header" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 rounded-md border border-[#e5eeff] p-3 sm:p-4" style="background-color: #eff4ff;">
        <div class="space-y-1 min-w-0">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-md bg-[#006398]/10">
                    <flux:icon name="signal" class="size-6 text-[#006398]" />
                </div>
                <div>
                    <flux:heading size="xl" class="!text-slate-950">Tiempo Real</flux:heading>
                    <p class="text-xs text-slate-500">Monitoreo de colaboradores, estados operativos y adherencia a la planificación.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-2.5 py-1 text-[10px] font-black tracking-widest text-emerald-700">
                    <span class="relative flex h-1.5 w-1.5"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span></span>
                    EN VIVO
                </span>
            </div>
            <div class="flex items-center gap-2 pl-11 text-xs">
                @if($stats['worker_active'])
                    <span class="text-slate-500">Sincronización activa · <span class="text-slate-800 font-medium">{{ $stats['worker_last_update'] }}</span></span>
                @else
                    <span class="text-rose-600 font-bold">Sincronización retrasada · Último dato {{ $stats['worker_last_update'] }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div x-data="{
                serverTime: new Date('{{ now()->toIso8601String() }}'),
                timer: null,
                init() {
                    const base = this.serverTime.getTime();
                    const wall = Date.now();
                    this.timer = setInterval(() => { this.serverTime = new Date(base + (Date.now() - wall)); }, 1000);
                },
                destroy() { clearInterval(this.timer); }
            }" class="flex items-center gap-3 sm:pr-1">
                <div class="flex flex-col items-end">
                    <span class="text-2xl font-bold font-mono tracking-tighter tabular-nums text-slate-950"
                        x-text="serverTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false })"></span>
                    <span class="text-[10px] uppercase font-semibold text-slate-400 tracking-widest leading-none">Hora actual</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <flux:button size="sm" variant="outline" wire:click="$set('paused', {{ $paused ? 'false' : 'true' }})" icon="{{ $paused ? 'play' : 'pause' }}" aria-label="Pausar o reanudar actualización">{{ $paused ? 'Reanudar' : 'Pausar' }}</flux:button>
                <flux:button size="sm" variant="outline" wire:click="$refresh" icon="arrow-path" aria-label="Actualizar ahora" />
                <x-wfm.tour-button :tour="'operations.realtime'" />
            </div>
        </div>
    </div>

    {{-- KPIs compactos --}}
    @php
        $concurrency = $expectedShiftCount > 0 ? round(($connectedCount / $expectedShiftCount) * 100) : null;
    @endphp
    <div class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4" aria-label="Indicadores operativos">
        <x-wfm.kpi :value="$connectedCount . '/' . $expectedShiftCount" label="Agentes conectados" :comparison="$concurrency !== null ? $concurrency . '% de concurrencia esperada' : 'sin base esperada'" icon="users" color="info" />
        <x-wfm.kpi :value="($stats['adherence_percent'] ?? 0) . '%'" label="Adherencia global" icon="check-badge" :color="($stats['adherence_percent'] ?? 0) >= 85 ? 'success' : 'danger'" />
        <x-wfm.kpi :value="$stats['non_adherent'] ?? 0" label="Fuera de adherencia" icon="exclamation-triangle" :color="($stats['non_adherent'] ?? 0) > 0 ? 'danger' : 'default'" />
        <x-wfm.kpi :value="$alertsTotal" label="Alertas operativas" :comparison="$alertsCritical . ' críticas'" icon="bell" :color="$alertsCritical > 0 ? 'danger' : ($alertsTotal > 0 ? 'warning' : 'default')" />
    </div>

    {{-- Filtros + chips rápidos --}}
    <flux:card class="p-3 !rounded-md">
        <div data-tour="realtime-filters" class="flex flex-col gap-2 lg:flex-row lg:items-end">
            <div class="min-w-0 flex-1">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Buscar por nombre o identificador…" icon="magnifying-glass" aria-label="Buscar colaboradores" />
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:flex gap-2">
                <flux:select wire:model.live="teamId" aria-label="Unidad organizacional" class="lg:w-44">
                    <option value="">Unidades</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="statusFilter" aria-label="Estado operativo" class="lg:w-40">
                    <option value="">Estados</option>
                    <option value="READY">READY</option>
                    <option value="NOT_READY">NOT_READY</option>
                    <option value="TALKING">TALKING</option>
                    <option value="WORK">WORK</option>
                    <option value="RESERVED">RESERVED</option>
                    <option value="LOGOUT">LOGOUT</option>
                </flux:select>
                <flux:select wire:model.live="expectedStateFilter" aria-label="Planificado" class="lg:w-44">
                    <option value="">Planificado</option>
                    @foreach($expectedStateOptions as $type => $label)
                        <option value="{{ $type }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="queueFilter" aria-label="Cola" class="lg:w-40">
                    <option value="">Colas</option>
                    @foreach($queues as $queue)
                        <option value="{{ $queue->name }}">{{ $queue->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="reasonFilter" aria-label="Motivo" class="lg:w-40">
                    <option value="">Motivos</option>
                    @foreach($reasons as $reason)
                        <option value="{{ $reason }}">{{ $reason }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="positionFilter" aria-label="Cargo" class="lg:w-40">
                    <option value="">Cargos</option>
                    @foreach($positions as $position)
                        <option value="{{ $position->id }}">{{ $position->name }}</option>
                    @endforeach
                </flux:select>
            </div>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-1.5" role="group" aria-label="Filtros rápidos">
            @foreach(['' => 'Todos', 'adherent' => 'En adherencia', 'non_adherent' => 'Fuera de adherencia', 'alerts' => 'Con alertas', 'disconnected' => 'Desconectados'] as $key => $label)
                <button type="button" wire:click="$set('quickFilter', {{ $key === '' ? 'null' : "'$key'" }})"
                    class="rounded-full border px-2.5 py-1 text-[11px] font-semibold transition-colors {{ $quickFilter === $key || ($key === '' && $quickFilter === null) ? 'border-[#006398] bg-[#006398] text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300' }}">
                    {{ $label }} <span class="tabular-nums opacity-80">({{ $quickCounts[$key === '' ? 'all' : $key] ?? 0 }})</span>
                </button>
            @endforeach
            <label class="ml-1 inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-600">
                <flux:checkbox wire:model.live="onlyActive" /> Solo activos
            </label>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" wire:click="$set('density', '{{ $density === 'compact' ? 'comfortable' : 'compact' }}')" class="text-[11px] font-semibold text-[#006398] hover:underline">Densidad: {{ $density === 'compact' ? 'compacta' : 'amplia' }}</button>
                <p class="text-xs text-slate-500 tabular-nums" wire:loading.remove>{{ $agents->total() }} registro(s)</p>
                <p class="text-xs text-[#006398] font-medium" wire:loading>Actualizando…</p>
                <flux:button wire:click="clearFilters" size="sm" variant="ghost" icon="x-mark">Limpiar</flux:button>
            </div>
        </div>
    </flux:card>

    {{-- Área de trabajo: tabla + panel lateral --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <flux:card data-tour="realtime-grid" class="p-0 overflow-hidden !rounded-md lg:col-span-2 min-w-0">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b bg-slate-50 sticky top-0 z-10">
                            <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-slate-500 cursor-pointer hover:text-slate-800 select-none" wire:click="sortBy('agent')">Agente {{ $sortField === 'agent' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</th>
                            <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-slate-500 cursor-pointer hover:text-slate-800 select-none" wire:click="sortBy('organization')">Organización {{ $sortField === 'organization' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</th>
                            <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-slate-500 cursor-pointer hover:text-slate-800 select-none" wire:click="sortBy('scheduled')">Programado / Real {{ $sortField === 'scheduled' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</th>
                            <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-slate-500 cursor-pointer hover:text-slate-800 select-none" wire:click="sortBy('adherence')">Adherencia {{ $sortField === 'adherence' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</th>
                            <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-slate-500 cursor-pointer hover:text-slate-800 select-none" wire:click="sortBy('alerts')">Alertas {{ $sortField === 'alerts' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</th>
                            <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-slate-500 text-right cursor-pointer hover:text-slate-800 select-none" wire:click="sortBy('duration')">Duración {{ $sortField === 'duration' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</th>
                            <th class="py-2 px-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($agents as $agent)
                            @php
                                $color = $agent->color_hex ?? match ($agent->current_state) {
                                    'READY' => 'green', 'TALKING' => 'blue', 'NOT_READY' => 'amber',
                                    'RESERVED' => 'slate', 'WORK' => 'amber', 'LOGOUT', 'OFFLINE' => 'zinc', default => 'zinc'
                                };
                                $duration = $agent->current_duration;
                                $isOffline = in_array($agent->current_state, ['LOGOUT', 'LOGGED_OUT', 'OFFLINE', 'UNKNOWN']);
                                $durationFormatted = $isOffline ? '—' : sprintf('%02d:%02d:%02d', floor($duration / 3600), floor(($duration % 3600) / 60), $duration % 60);
                                $rowPad = $density === 'compact' ? 'py-1.5' : 'py-3';
                            @endphp
                            <tr @class(['hover:bg-slate-50/70 transition-colors', 'bg-rose-50/40' => !$agent->is_adherent])>
                                <td class="py-1.5 px-3 {{ $rowPad }}">
                                    <div class="flex items-center gap-2">
                                        <flux:avatar :name="$agent->first_name . ' ' . $agent->last_name" size="xs" class="shrink-0" />
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-900 truncate">{{ $agent->first_name }} {{ $agent->last_name }}</p>
                                            <p class="text-[10px] text-slate-500 font-mono">#{{ $agent->emp_id }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 {{ $rowPad }}">
                                    <p class="text-[11px] text-slate-700">{{ $agent->position_name ?? '—' }}</p>
                                    <p class="text-[10px] text-slate-500">{{ $agent->team_name ?? 'Sin unidad' }}</p>
                                </td>
                                <td class="px-3 {{ $rowPad }}">
                                    <p class="text-[11px] text-slate-500 flex items-center gap-1"><span class="w-2 h-2 rounded-sm inline-block" style="background-color: {{ $agent->expected_state['color'] ?? '#6b7280' }}"></span>{{ $agent->expected_state['label'] ?? '—' }}</p>
                                    <p class="mt-0.5"><flux:badge :color="$color" size="sm">{{ $agent->display_name ?? $agent->current_state }}</flux:badge></p>
                                    @if($agent->current_queue && $agent->current_state === 'TALKING')
                                        <p class="text-[10px] text-[#006398] font-semibold uppercase truncate max-w-[140px]">{{ $agent->current_queue }}</p>
                                    @elseif($agent->reason_code)
                                        <p class="text-[10px] text-slate-500 italic truncate max-w-[140px]">{{ $agent->reason_code }}</p>
                                    @endif
                                </td>
                                <td class="px-3 {{ $rowPad }}">
                                    @if($agent->is_adherent)
                                        <x-wfm.agent-status status="available" label="Coincide" size="xs" />
                                    @else
                                        <x-wfm.agent-status status="busy" label="Desviación" size="xs" />
                                    @endif
                                </td>
                                <td class="px-3 {{ $rowPad }}">
                                    @forelse($agent->alerts as $alert)
                                        <p class="text-[11px] font-medium {{ $alert['level'] === 'critical' ? 'text-rose-700' : 'text-amber-700' }} whitespace-nowrap" title="{{ $alert['label'] }}">{{ $alert['label'] }}</p>
                                    @empty
                                        <span class="text-[11px] text-slate-300">—</span>
                                    @endforelse
                                </td>
                                <td class="px-3 {{ $rowPad }} text-right font-mono font-bold tabular-nums text-sm {{ count($agent->alerts) > 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ $durationFormatted }}</td>
                                <td class="px-3 {{ $rowPad }} text-right whitespace-nowrap">
                                    <flux:button variant="ghost" size="xs" icon="eye" wire:click="showDetails({{ $agent->emp_id }})" aria-label="Ver detalle" />
                                    @if($currentWeekId)
                                        <flux:button variant="ghost" size="xs" icon="calendar" href="{{ route('schedules.planning.employee', ['week' => $currentWeekId, 'employee' => $agent->emp_id]) }}" wire:navigate aria-label="Ver horario" />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-0">
                                <div class="flex flex-col items-center py-10 text-center">
                                    <flux:icon name="users" class="mb-3 size-8 text-slate-300" />
                                    <flux:heading size="sm">Sin colaboradores</flux:heading>
                                    <flux:subheading>No se encontraron registros con los filtros aplicados.</flux:subheading>
                                </div>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($agents->hasPages())
                <div class="p-3 border-t">{{ $agents->links() }}</div>
            @endif
        </flux:card>

        {{-- Panel lateral de telemetría --}}
        <aside class="space-y-3 lg:sticky lg:top-4 min-w-0" aria-label="Telemetría">
            <x-wfm.section title="Alertas activas" :description="$alertsTotal . ' en la vista filtrada'">
                @if($alertsFeed->isEmpty())
                    <p class="text-[11px] text-slate-400">Sin alertas activas.</p>
                @else
                    <ul class="max-h-64 overflow-y-auto space-y-1.5">
                        @foreach($alertsFeed as $al)
                            <li>
                                <button type="button" wire:click="showDetails({{ $al['agent_id'] }})" class="w-full text-left flex items-center gap-2 rounded-[4px] border px-2 py-1.5 text-[11px] transition-colors {{ $al['level'] === 'critical' ? 'border-rose-200 bg-rose-50/60 hover:bg-rose-50' : 'border-amber-200 bg-amber-50/60 hover:bg-amber-50' }}">
                                    <span class="font-bold text-slate-800 truncate">{{ $al['agent_name'] }}</span>
                                    <span class="ml-auto shrink-0 font-semibold {{ $al['level'] === 'critical' ? 'text-rose-700' : 'text-amber-700' }}">{{ $al['label'] }}</span>
                                    <span class="font-mono tabular-nums text-slate-500 shrink-0">{{ gmdate('i:s', min($al['duration'], 3599)) }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Colas y actividad" description="Derivado de los agentes visibles">
                @if($queuesSummary->isEmpty())
                    <p class="text-[11px] text-slate-400">Sin actividad en colas en este momento.</p>
                @else
                    <ul class="space-y-1.5">
                        @foreach($queuesSummary as $q)
                            <li class="flex items-center justify-between gap-2 rounded-[4px] border border-slate-200 px-2 py-1.5 text-[11px]">
                                <span class="font-bold text-slate-800 truncate">{{ $q['queue'] }}</span>
                                <span class="tabular-nums text-slate-600 shrink-0">{{ $q['attending'] }} atendiendo · {{ $q['total'] }} vinculados</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-1.5 text-[10px] text-slate-400">Llamadas en espera y nivel de servicio no disponibles en la telemetría actual.</p>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Distribución de estados">
                @php $distTotal = max($distribution->sum(), 1); @endphp
                <div class="flex h-3 overflow-hidden rounded-full" role="img" aria-label="Distribución de estados">
                    @foreach($distribution as $state => $count)
                        <div class="{{ match($state) { 'TALKING' => 'bg-[#0284c7]', 'READY' => 'bg-emerald-500', 'WORK' => 'bg-violet-500', 'RESERVED' => 'bg-cyan-500', 'NOT_READY' => 'bg-amber-500', default => 'bg-slate-300' } }}" style="width: {{ max(2, ($count / $distTotal) * 100) }}%" title="{{ $state }}: {{ $count }}"></div>
                    @endforeach
                </div>
                <ul class="mt-2 space-y-1">
                    @foreach($distribution as $state => $count)
                        <li class="flex items-center justify-between text-[11px]">
                            <span class="font-medium text-slate-600">{{ $state }}</span>
                            <span class="font-mono font-bold tabular-nums text-slate-800">{{ $count }} <span class="font-normal text-slate-400">({{ round(($count / $distTotal) * 100) }}%)</span></span>
                        </li>
                    @endforeach
                </ul>
            </x-wfm.section>

            <x-wfm.section title="Referencia de adherencia" description="Umbrales configurados">
                @php
                    $fmt = fn($s) => $s >= 60 ? intdiv((int) $s, 60) . ' min' : (int) $s . ' s';
                    $thresholds = [
                        'Auxiliar prolongado' => $operationalSettings['personal_time_threshold'] ?? null,
                        'Reservado atascado' => $operationalSettings['stuck_reserved_threshold'] ?? null,
                        'Llamada prolongada' => $operationalSettings['long_talking_threshold'] ?? null,
                        'Exceso de extra' => $operationalSettings['overtime_threshold'] ?? null,
                        'Gracia de adherencia' => $operationalSettings['adherence_alert_threshold'] ?? null,
                    ];
                @endphp
                <ul class="space-y-1">
                    @foreach($thresholds as $label => $val)
                        <li class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-600">{{ $label }}</span>
                            <span class="font-mono font-bold tabular-nums text-slate-800">{{ $val === null ? '—' : $fmt($val) }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-wfm.section>
        </aside>
    </div>

    {{-- Detalle del colaborador --}}
    <flux:modal name="agent-details-modal" class="md:w-[680px] space-y-4">
        @if($selectedAgent)
            <div class="flex items-center gap-3">
                <flux:avatar :name="$selectedAgent->first_name . ' ' . $selectedAgent->last_name" size="sm" />
                <div class="min-w-0">
                    <flux:heading size="lg" class="truncate">{{ $selectedAgent->first_name }} {{ $selectedAgent->last_name }}</flux:heading>
                    <flux:subheading>{{ $selectedAgent->position_name }} • {{ $selectedAgent->team_name }}</flux:subheading>
                </div>
                <div class="ml-auto flex gap-1.5 shrink-0">
                    <flux:badge size="sm" :color="$selectedAgent->is_adherent ? 'green' : 'red'">{{ $selectedAgent->is_adherent ? 'Coincide' : 'Desviación' }}</flux:badge>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Estado observado (Cisco)</p>
                    <p class="text-sm font-bold font-mono">{{ $selectedAgent->current_state }}{{ $selectedAgent->reason_code ? ' · ' . $selectedAgent->reason_code : '' }}</p>
                    <p class="text-[11px] text-slate-500 tabular-nums">Desde {{ $selectedAgent->last_changed_at ? \Carbon\Carbon::parse($selectedAgent->last_changed_at)->format('H:i:s') : '—' }}</p>
                    @if($selectedAgent->current_queue && $selectedAgent->current_state === 'TALKING')
                        <p class="mt-1 text-[11px] font-bold text-[#006398] uppercase">{{ $selectedAgent->current_queue }}</p>
                    @endif
                </div>
                <div class="rounded-[4px] border border-slate-200 p-3" style="border-left: 3px solid {{ $selectedAgent->expected_state['color'] ?? '#6b7280' }};">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Actividad esperada (planificación)</p>
                    <p class="text-sm font-bold">{{ $selectedAgent->expected_state['label'] ?? 'Sin dato' }}</p>
                    @if(isset($selectedAgent->expected_state['start_time']) && isset($selectedAgent->expected_state['end_time']))
                        <p class="text-[11px] text-slate-500 tabular-nums">{{ \Carbon\Carbon::parse($selectedAgent->expected_state['start_time'])->format('H:i') }} – {{ \Carbon\Carbon::parse($selectedAgent->expected_state['end_time'])->format('H:i') }}</p>
                    @endif
                </div>
            </div>

            <div class="rounded-[4px] border border-[#006398]/25 bg-[#006398]/5 p-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-[#00476e]">Adherencia real · hoy</p>
                    @if(!empty($selectedAgent->real_adherence))
                        <p class="text-xl font-black tabular-nums {{ $selectedAgent->real_adherence['percentage'] >= 85 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $selectedAgent->real_adherence['percentage'] }}%</p>
                    @endif
                </div>
                @if(!empty($selectedAgent->real_adherence))
                    <p class="mt-1 text-[11px] text-slate-600 tabular-nums">
                        {{ gmdate('H:i:s', (int) $selectedAgent->real_adherence['adherent_seconds']) }} adherentes
                        de {{ gmdate('H:i:s', (int) $selectedAgent->real_adherence['scheduled_seconds']) }} programados.
                        Esperado: {{ $selectedAgent->expected_state['label'] ?? '—' }} · Observado: {{ $selectedAgent->current_state }}.
                        Calculado por el caso de uso de adherencia real.
                    </p>
                @else
                    <p class="mt-1 text-[11px] text-slate-500">Sin información suficiente para calcular la adherencia de hoy.</p>
                @endif
            </div>

            <div>
                <flux:heading size="sm" class="mb-1">Línea de tiempo de hoy</flux:heading>
                <livewire:operations.agent-timeline :employeeId="$selectedAgent->employee_id" wire:key="timeline-{{ $selectedAgent->employee_id }}" />
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="subtle">Cerrar</flux:button></flux:modal.close>
                @if($currentWeekId)
                    <flux:button variant="outline" size="sm" icon="calendar" href="{{ route('schedules.planning.employee', ['week' => $currentWeekId, 'employee' => $selectedAgent->employee_id]) }}" wire:navigate>Ver horario</flux:button>
                @endif
            </div>
        @endif
    </flux:modal>
</div>
