<div wire:poll.{{ $refreshInterval }}s class="space-y-4 flex-1 flex flex-col">
    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-md border border-[#e5eeff] p-3 sm:p-4" style="background-color: #eff4ff;">
        <div>
            <flux:heading size="xl" class="!text-slate-950">Disponibilidad Intradía</flux:heading>
            <p class="text-xs text-slate-500">Capacidad humana disponible ahora y su distribución. Consulta de supervisión, sin gestión operativa.</p>
            <p class="mt-1 text-[11px] text-slate-500">Actualizado: <span class="font-mono tabular-nums">{{ now()->format('H:i:s') }}</span> · refresco cada {{ $refreshInterval }}s{{ $teamId ? ' · equipo filtrado' : '' }}</p>
        </div>
        <x-wfm.tour-button :tour="'operations.availability'" />
    </div>

    @php $m = $this->realtimeMetrics; @endphp

    {{-- Resumen de disponibilidad --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4" aria-label="Resumen de disponibilidad">
        <x-wfm.kpi :value="$m['total_scheduled']" label="Programados ahora" icon="calendar" />
        <x-wfm.kpi :value="$m['bucket_counts']['efectivos']" label="Disponibles efectivos" icon="check-badge" color="success" />
        <x-wfm.kpi :value="$m['bucket_counts']['ocupados'] + $m['bucket_counts']['en_pausa'] + $m['bucket_counts']['ausentes'] + $m['bucket_counts']['desconectados'] + $m['bucket_counts']['excepcionados']" label="No disponibles" icon="pause-circle" color="warning" />
        <x-wfm.kpi :value="$m['bucket_counts']['sin_info']" label="Sin información" icon="question-mark-circle" />
    </div>

    {{-- Capacidad planificada vs efectiva --}}
    <x-wfm.section title="Capacidad disponible" description="Criterio aplicado (provisional, pendiente de caso de uso backend): efectivo = programado ∩ conectado ∩ READY">
        @php
            $planned = $m['capacity_planned'];
            $effective = $m['capacity_effective'];
            $pct = $planned > 0 ? round(($effective / $planned) * 100) : 0;
        @endphp
        <div class="flex items-end justify-between gap-2">
            <p class="text-2xl font-black tabular-nums text-slate-950">{{ $effective }}<span class="text-sm font-bold text-slate-400"> / {{ $planned }}</span></p>
            <p class="text-xs font-bold tabular-nums {{ $pct >= 80 ? 'text-emerald-700' : ($pct >= 50 ? 'text-amber-700' : 'text-rose-700') }}">{{ $pct }}% efectiva</p>
        </div>
        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Capacidad efectiva {{ $pct }}%">
            <div class="h-full rounded-full bg-[#006398]" style="width: {{ $pct }}%"></div>
        </div>
        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-slate-600">
            <span>Efectivos: <strong class="tabular-nums">{{ $m['bucket_counts']['efectivos'] }}</strong></span>
            <span>Ocupados: <strong class="tabular-nums">{{ $m['bucket_counts']['ocupados'] }}</strong></span>
            <span>En pausa: <strong class="tabular-nums">{{ $m['bucket_counts']['en_pausa'] }}</strong></span>
            <span>Ausentes: <strong class="tabular-nums">{{ $m['bucket_counts']['ausentes'] }}</strong></span>
            <span>Desconectados: <strong class="tabular-nums">{{ $m['bucket_counts']['desconectados'] }}</strong></span>
            <span>Excepcionados: <strong class="tabular-nums">{{ $m['bucket_counts']['excepcionados'] }}</strong></span>
        </div>
    </x-wfm.section>

    {{-- Distribución de estados --}}
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <x-wfm.section title="Distribución por estado" description="Todos los estados reportados" class="lg:col-span-2 h-full">
            @php
                $stateColors = ['TALKING' => 'bg-[#0284c7]', 'READY' => 'bg-emerald-500', 'WORK' => 'bg-violet-500', 'RESERVED' => 'bg-cyan-500', 'NOT_READY' => 'bg-amber-500', 'LOGOUT' => 'bg-slate-400', 'OFFLINE' => 'bg-slate-300', 'UNKNOWN' => 'bg-slate-200'];
                $distTotal = max(array_sum($m['states_dist']), 1);
            @endphp
            @if(empty($m['states_dist']))
                <p class="text-[11px] text-slate-400">Sin estados reportados.</p>
            @else
                <div class="flex h-3 overflow-hidden rounded-full" role="img" aria-label="Distribución de estados">
                    @foreach($m['states_dist'] as $state => $count)
                        <div class="{{ $stateColors[$state] ?? 'bg-slate-300' }}" style="width: {{ max(2, ($count / $distTotal) * 100) }}%" title="{{ $state }}: {{ $count }}"></div>
                    @endforeach
                </div>
                <ul class="mt-2 space-y-1">
                    @foreach($m['states_dist'] as $state => $count)
                        <li class="flex items-center justify-between text-[11px]">
                            <span class="font-medium text-slate-600">{{ $state }}</span>
                            <span class="font-mono font-bold tabular-nums">{{ $count }} <span class="font-normal text-slate-400">({{ round(($count / $distTotal) * 100) }}%)</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if(!empty($m['not_ready_breakdown']))
                <p class="mt-3 text-[10px] font-bold uppercase tracking-wide text-slate-500">Motivos de pausa</p>
                <ul class="mt-1 space-y-1">
                    @foreach($m['not_ready_breakdown'] as $reason => $count)
                        <li class="flex items-center justify-between text-[11px] text-slate-600">
                            <span>{{ $reason ?: 'Sin motivo' }}</span>
                            <span class="font-mono font-bold tabular-nums">{{ $count }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-wfm.section>

        {{-- Disponibilidad por equipo --}}
        <x-wfm.section title="Disponibilidad por equipo" description="Programados vs efectivos" class="lg:col-span-3 h-full">
            @if(empty($m['by_team']))
                <p class="text-[11px] text-slate-400">Sin equipos con personal programado.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[420px] text-left text-xs">
                        <thead>
                            <tr class="border-b text-[10px] uppercase tracking-wider text-slate-500">
                                <th class="py-1.5 pr-2 font-semibold">Equipo</th>
                                <th class="py-1.5 px-2 font-semibold text-right">Programados</th>
                                <th class="py-1.5 px-2 font-semibold text-right">Efectivos</th>
                                <th class="py-1.5 pl-2 font-semibold text-right">% efectiva</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($m['by_team'] as $row)
                                @php $tpct = $row['scheduled'] > 0 ? round(($row['effective'] / $row['scheduled']) * 100) : 0; @endphp
                                <tr>
                                    <td class="py-1.5 pr-2 font-bold text-slate-800 truncate max-w-[220px]">{{ $row['team'] }}</td>
                                    <td class="py-1.5 px-2 text-right font-mono tabular-nums">{{ $row['scheduled'] }}</td>
                                    <td class="py-1.5 px-2 text-right font-mono font-bold tabular-nums {{ $tpct >= 80 ? 'text-emerald-700' : ($tpct >= 50 ? 'text-amber-700' : 'text-rose-700') }}">{{ $row['effective'] }}</td>
                                    <td class="py-1.5 pl-2 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-[#006398]" style="width: {{ $tpct }}%"></div></div>
                                            <span class="font-mono tabular-nums font-bold">{{ $tpct }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-wfm.section>
    </div>

    {{-- Listado de colaboradores --}}
    <flux:card class="p-3 !rounded-md">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
            <div class="w-full sm:w-56">
                <flux:select wire:model.live="teamId" aria-label="Filtrar por equipo">
                    <flux:select.option value="">Todos los equipos</flux:select.option>
                    @foreach($m['team_options'] as $team)
                        <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full sm:w-56">
                <flux:select wire:model.live="estadoFilter" aria-label="Filtrar por situación">
                    <flux:select.option value="">Todas las situaciones</flux:select.option>
                    <flux:select.option value="efectivos">Disponibles efectivos</flux:select.option>
                    <flux:select.option value="ocupados">Ocupados</flux:select.option>
                    <flux:select.option value="en_pausa">En pausa</flux:select.option>
                    <flux:select.option value="ausentes">Ausentes</flux:select.option>
                    <flux:select.option value="desconectados">Desconectados</flux:select.option>
                    <flux:select.option value="excepcionados">Excepcionados</flux:select.option>
                    <flux:select.option value="sin_info">Sin información</flux:select.option>
                </flux:select>
            </div>
            <p class="text-xs text-slate-500 tabular-nums" wire:loading.remove>{{ $m['agents_total'] }} colaborador(es){{ $m['agents_truncated'] ? ' · mostrando 150, refine por equipo' : '' }}</p>
            <p class="text-xs text-[#006398] font-medium" wire:loading>Actualizando…</p>
        </div>
    </flux:card>

    <flux:card class="p-0 overflow-hidden !rounded-md">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b bg-slate-50 sticky top-0 z-10">
                        <th class="py-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Colaborador</th>
                        <th class="py-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Programado / Real</th>
                        <th class="py-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Actividad y duración</th>
                        <th class="py-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Situación</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($m['agents'] as $a)
                        @php
                            $bucketLabels = ['efectivos' => 'Disponible efectivo', 'ocupados' => 'Ocupado', 'en_pausa' => 'En pausa', 'ausentes' => 'Ausente', 'desconectados' => 'Desconectado', 'excepcionados' => 'Excepcionado', 'sin_info' => 'Sin información'];
                            $bucketColors = ['efectivos' => 'success', 'ocupados' => 'info', 'en_pausa' => 'warning', 'ausentes' => 'danger', 'desconectados' => 'neutral', 'excepcionados' => 'violet', 'sin_info' => 'neutral'];
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-2 px-3">
                                <p class="text-xs font-bold truncate max-w-[200px]">{{ $a['name'] }}</p>
                                <p class="text-[10px] text-slate-500">{{ $a['team'] }}</p>
                            </td>
                            <td class="py-2 px-3">
                                <p class="text-[11px] text-slate-500">Prog: <span class="font-semibold text-slate-700">en turno</span></p>
                                <p class="text-[11px]">Real: <span class="font-mono font-bold">{{ $a['state'] }}</span>{{ $a['reason'] ? ' <span class="italic text-slate-500">' . e($a['reason']) . '</span>' : '' }}</p>
                            </td>
                            <td class="py-2 px-3 text-[11px] text-slate-600 tabular-nums">
                                @if($a['queue'])<span class="font-semibold text-[#006398]">{{ $a['queue'] }}</span> · @endif{{ gmdate('H:i:s', min($a['duration'], 86399)) }}
                            </td>
                            <td class="py-2 px-3"><flux:badge size="sm" :color="$bucketColors[$a['bucket']] ?? 'neutral'">{{ $bucketLabels[$a['bucket']] ?? $a['bucket'] }}</flux:badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-0">
                            <div class="flex flex-col items-center py-8 text-center">
                                <flux:icon name="users" class="mb-2 size-7 text-slate-300" />
                                <flux:heading size="sm">Sin colaboradores</flux:heading>
                                <flux:subheading>No hay personal programado con estos filtros.</flux:subheading>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </flux:card>

    {{-- Colas (compacto, existente) --}}
    <x-wfm.section title="Colas en atención" description="Volumen transaccional por cola">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-left text-xs">
                <thead>
                    <tr class="border-b text-[10px] uppercase tracking-wider text-slate-500">
                        <th class="py-1.5 pr-2 font-semibold">Cola</th>
                        <th class="py-1.5 px-2 font-semibold text-center">Espera</th>
                        <th class="py-1.5 px-2 font-semibold text-center">SL %</th>
                        <th class="py-1.5 px-2 font-semibold text-center">Hablando</th>
                        <th class="py-1.5 px-2 font-semibold text-center">Ofrecidas</th>
                        <th class="py-1.5 pl-2 font-semibold text-center">Atendidas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($m['csq_summary'] as $csq)
                        <tr>
                            <td class="py-1.5 pr-2 font-bold truncate max-w-[220px]">{{ $csq->csq_name }}</td>
                            <td class="py-1.5 px-2 text-center font-mono tabular-nums {{ $csq->calls_waiting > 5 ? 'text-rose-700 font-bold' : '' }}">{{ $csq->calls_waiting }}</td>
                            <td class="py-1.5 px-2 text-center tabular-nums">{{ number_format($csq->service_level_short_term, 0) }}%</td>
                            <td class="py-1.5 px-2 text-center font-mono font-bold tabular-nums text-[#006398]">{{ $csq->agents_talking }}</td>
                            <td class="py-1.5 px-2 text-center tabular-nums text-slate-500">{{ $csq->total_calls_since_midnight }}</td>
                            <td class="py-1.5 pl-2 text-center tabular-nums text-emerald-700">{{ $csq->calls_handled_since_midnight }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-xs text-slate-500">No hay datos de colas. Ejecute la sincronización.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-wfm.section>

    <p class="text-[11px] text-slate-400">Alcance: disponibilidad agregada y efectiva del momento. El detalle por colaborador está en Tiempo Real; la suficiencia frente a demanda en Capacidad; el dimensionamiento en Dotación.</p>
</div>
