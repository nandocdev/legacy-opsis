<div class="space-y-4">
    {{-- Sec 1 · Contexto + situación general --}}
    <div class="flex flex-wrap items-center justify-between gap-3 p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-wfm-surface-border rounded-[6px]">
        <div class="min-w-0">
            <flux:heading size="xl" class="!text-slate-950">Dashboard del Equipo</flux:heading>
            <flux:subheading>Visión consolidada de disponibilidad, cumplimiento y solicitudes.</flux:subheading>
            @if($teamId)
                <p class="mt-1 text-[11px] text-slate-500">Datos actualizados a las <span class="font-mono tabular-nums">{{ $dataRefreshedAt ?: now()->format('H:i:s') }}</span></p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <flux:select wire:model.live="teamId" placeholder="Seleccionar equipo" class="w-56">
                @foreach($teams as $team)
                    <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="selectedDate" class="w-44" aria-label="Fecha de consulta">
                @for($i = 0; $i <= 6; $i++)
                    @php $d = now()->subDays($i); @endphp
                    <flux:select.option value="{{ $d->toDateString() }}">
                        {{ $i === 0 ? 'Hoy' : $d->locale('es')->translatedFormat('l d F') }}
                    </flux:select.option>
                @endfor
            </flux:select>
        </div>
    </div>

    @if(!$teamId)
        <x-wfm.empty icon="users" message="Seleccione un equipo para ver su dashboard" />
    @else
        @php
            $h = $headcount;
            $sd = $stateDistribution;
            $totalAgents = max($h['total'] ?? 0, 0);
            $readyNow = $sd['READY'] ?? 0;
            $connectedNow = array_sum([$sd['TALKING'] ?? 0, $readyNow, $sd['WORK'] ?? 0, $sd['RESERVED'] ?? 0]);
            $pendingCount = count($pendingRequests);
            $rosterCol = collect($roster);
            $withShift = $rosterCol->where('adherence', 'SHIFT')->count();
            $compliancePct = $rosterCol->count() > 0 ? round(($withShift / $rosterCol->count()) * 100, 1) : 0;
        @endphp

        {{-- KPIs ejecutivos --}}
        <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-6" aria-label="Indicadores del equipo">
            <x-wfm.kpi :value="$h['total'] ?? 0" label="Colaboradores asignados" :comparison="'Shrinkage ' . ($h['shrinkage'] ?? 0) . '%'" icon="users" />
            <x-wfm.kpi :value="$coverage['scheduled'] ?? 0" label="Programados hoy" :comparison="'de ' . $totalAgents . ' asignados'" icon="calendar" color="info" />
            <x-wfm.kpi :value="$readyNow" label="Disponibles ahora" :comparison="$connectedNow . ' conectados en total'" icon="check-badge" color="success" />
            <x-wfm.kpi :value="$h['absent'] ?? 0" label="Ausentes" :comparison="'Vacaciones ' . ($h['vacation'] ?? 0) . ' · Permisos ' . ($h['leave'] ?? 0)" icon="x-circle" :color="($h['absent'] ?? 0) > 0 ? 'warning' : 'default'" />
            <x-wfm.kpi :value="$pendingCount" label="Solicitudes pendientes" :comparison="$pendingCount > 0 ? 'requieren atención' : 'sin pendientes'" icon="inbox" :color="$pendingCount > 0 ? 'warning' : 'default'" />
            <x-wfm.kpi :value="$compliancePct . '%'" label="En programación" :comparison="$withShift . ' de ' . $rosterCol->count() . ' en turno'" icon="chart-pie" :color="$compliancePct >= 80 ? 'success' : ($compliancePct >= 50 ? 'warning' : 'danger')" />
        </div>

        {{-- Alertas que requieren atención --}}
        @if(!empty($alerts))
            <x-wfm.section title="Requiere atención" description="Situaciones detectadas en el estado actual">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-1.5">
                    @foreach(array_slice($alerts, 0, 4) as $alert)
                        <div class="flex items-start gap-2 p-2 rounded text-xs {{ $alert['level'] === 'danger' ? 'bg-wfm-danger/5 border border-wfm-danger/20' : 'bg-amber-50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-800/20' }}">
                            @if($alert['level'] === 'danger')
                                <flux:icon.exclamation-circle class="w-3.5 h-3.5 mt-0.5 shrink-0 text-wfm-danger" />
                            @else
                                <flux:icon.exclamation-triangle class="w-3.5 h-3.5 mt-0.5 shrink-0 text-amber-500" />
                            @endif
                            <span>{{ $alert['message'] }}</span>
                        </div>
                    @endforeach
                </div>
                @if(count($alerts) > 4)
                    <p class="mt-2 text-[11px] text-slate-500">+{{ count($alerts) - 4 }} situaciones más en el listado completo.</p>
                @endif
            </x-wfm.section>
        @endif

        {{-- Sec 2 · Situación operativa --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-wfm.section title="Disponibilidad del equipo" :description="'Referencia: ' . ($dataRefreshedAt ?: now()->format('H:i:s'))" class="h-full">
                @php
                    $distRows = [
                        ['Disponible', $sd['READY'] ?? 0, 'bg-wfm-success'],
                        ['En atención', $sd['TALKING'] ?? 0, 'bg-wfm-info'],
                        ['Trabajo posterior', $sd['WORK'] ?? 0, 'bg-purple-500'],
                        ['Reservado', $sd['RESERVED'] ?? 0, 'bg-cyan-500'],
                        ['No disponible', $sd['NOT_READY'] ?? 0, 'bg-amber-400'],
                        ['Almuerzo', $sd['NOT_READY_LUNCH'] ?? 0, 'bg-orange-400'],
                        ['Descanso', $sd['NOT_READY_BREAK'] ?? 0, 'bg-yellow-400'],
                        ['Desconectado', $sd['OFFLINE'] ?? 0, 'bg-wfm-danger'],
                    ];
                    $distTotal = max(array_sum(array_column($distRows, 1)), 1);
                @endphp
                <div class="space-y-2 text-xs">
                    @foreach($distRows as [$label, $count, $color])
                        @php $pct = round(($count / $distTotal) * 100, 1); @endphp
                        <div class="flex items-center gap-2 p-1.5 bg-wfm-surface rounded">
                            <span class="w-32 shrink-0 text-wfm-navy-700 font-medium truncate" title="{{ $label }}">{{ $label }}</span>
                            <div class="flex-1 h-2 bg-wfm-surface-border rounded-full overflow-hidden" role="img" aria-label="{{ $label }}: {{ $pct }}%">
                                <div class="h-full rounded-full {{ $color }}" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="font-mono text-wfm-navy-700 w-10 text-right tabular-nums">{{ $count }}</span>
                            <span class="text-wfm-surface-muted w-12 text-right tabular-nums">{{ $pct }}%</span>
                        </div>
                    @endforeach
                </div>
            </x-wfm.section>

            <x-wfm.section title="Cobertura por franja" description="Colaboradores programados por hora" class="h-full">
                @php
                    $covHours = $coverage['hours'] ?? [];
                    $covMax = max($covHours ?: [1]);
                @endphp
                @if(empty($covHours) || array_sum($covHours) === 0)
                    <x-wfm.empty icon="calendar" message="Sin programación para este día." class="h-40" />
                @else
                    <div class="overflow-x-auto pb-1">
                        <div class="flex items-end gap-1 min-w-[420px] h-32" role="img" aria-label="Cobertura programada por hora">
                            @foreach($covHours as $hour => $count)
                                <div class="flex-1 flex flex-col items-center gap-1 min-w-0">
                                    <span class="text-[9px] font-mono text-wfm-surface-muted tabular-nums">{{ $count }}</span>
                                    <div class="w-full rounded-sm {{ $count === 0 ? 'bg-wfm-danger/30' : 'bg-[#006398]/80' }}" style="height: {{ max(4, ($count / max($covMax, 1)) * 88) }}px;" title="{{ sprintf('%02d:00', $hour) }} — {{ $count }} programados"></div>
                                    <span class="text-[8px] text-wfm-surface-muted font-mono">{{ sprintf('%02d', $hour) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-slate-600">
                        <span>Pico: <strong class="tabular-nums">{{ $coverage['peak'] ?? 0 }}</strong> ({{ implode(', ', array_map(fn($hh) => sprintf('%02d:00', $hh), $coverage['peak_hours'] ?? [])) ?: '—' }})</span>
                        @if(!empty($coverage['empty_hours']))
                            <span class="text-wfm-danger font-medium">Sin dotación: {{ implode(', ', array_map(fn($hh) => sprintf('%02d:00', $hh), $coverage['empty_hours'])) }}</span>
                        @else
                            <span class="text-wfm-success font-medium">Sin brechas de cobertura</span>
                        @endif
                    </div>
                @endif
            </x-wfm.section>
        </div>

        {{-- Sec 3 · Cumplimiento --}}
        <x-wfm.section title="Cumplimiento de horarios" description="Programación frente a estado registrado · criterio operativo, no disciplinario">
            <div class="mb-3 flex items-center justify-between gap-2 rounded-[6px] border border-wfm-surface-border bg-wfm-surface px-3 py-2.5">
                <div>
                    <span class="text-2xl font-bold font-mono text-wfm-navy-900 dark:text-white tabular-nums">{{ $compliancePct }}%</span>
                    <span class="ml-2 text-[11px] text-wfm-surface-muted">del equipo dentro de su programación</span>
                </div>
                @if($compliancePct !== null)
                    <x-wfm.adherence-badge :value="$compliancePct" />
                @endif
            </div>
            <div class="overflow-x-auto">
                <x-wfm.table :headers="['Colaborador', 'Horario', 'Estado', 'Cumplimiento', 'Ocupación', 'Productividad']" compact>
                    @forelse($roster as $row)
                        @php
                            $sched = $schedulesByEmployee[$row['id']] ?? null;
                            $adh = $row['adherence'] ?? 'OFF';
                        @endphp
                        <flux:table.row>
                            <flux:table.cell class="font-medium text-xs">{{ $row['name'] }}</flux:table.cell>
                            <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $sched ? $sched['start'] . '–' . $sched['end'] : '—' }}</span></flux:table.cell>
                            <flux:table.cell>
                                <span class="inline-flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full {{ $row['is_connected'] ? 'bg-wfm-success' : 'bg-wfm-danger' }}"></span>
                                    <span class="font-mono text-xs">{{ $row['state'] }}</span>
                                    @if($row['reason'])
                                        <span class="text-[9px] text-wfm-surface-muted">({{ $row['reason'] }})</span>
                                    @endif
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                @if($adh === 'SHIFT')
                                    <x-wfm.agent-status status="available" label="En programación" size="xs" />
                                @elseif($adh === 'INTRADAY')
                                    <x-wfm.agent-status status="busy" label="Actividad programada" size="xs" />
                                @else
                                    <x-wfm.agent-status status="offline" label="Fuera de turno" size="xs" />
                                @endif
                            </flux:table.cell>
                            <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $row['occupancy'] }}%</span></flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-1.5">
                                    <div class="h-1.5 w-12 bg-wfm-surface-border rounded-full overflow-hidden">
                                        <div class="h-full rounded-full {{ $row['productivity'] >= 80 ? 'bg-wfm-success' : ($row['productivity'] >= 60 ? 'bg-wfm-warning' : 'bg-wfm-danger') }}"
                                            style="width: {{ min(100, $row['productivity']) }}%"></div>
                                    </div>
                                    <span class="font-mono text-[10px] tabular-nums {{ $row['productivity'] >= 80 ? 'text-wfm-success' : ($row['productivity'] >= 60 ? 'text-wfm-warning' : 'text-wfm-danger') }}">{{ $row['productivity'] }}%</span>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="text-center text-wfm-surface-muted text-xs py-8">
                                Sin agentes en este equipo
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </x-wfm.table>
            </div>
        </x-wfm.section>

        {{-- AHT por Agente y Cola --}}
        <x-wfm.section title="AHT por Agente y Cola">
            <div wire:key="aht-chart-{{ $teamId }}-{{ $selectedDate }}">
                <x-apex-chart id="aht-queue-chart" :options="$ahtChartOptions" height="290px" />
            </div>
        </x-wfm.section>

        {{-- Sec 4 · Gestión y seguimiento --}}
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
            <x-wfm.section title="Solicitudes pendientes" :description="$pendingCount . ' por atender'" class="lg:col-span-3 h-full">
                @if(empty($pendingRequests))
                    <x-wfm.empty icon="inbox" message="Sin solicitudes pendientes del equipo." class="h-40" />
                @else
                    <ul class="space-y-1.5">
                        @foreach($pendingRequests as $req)
                            <li class="flex flex-wrap items-center gap-2 rounded-[6px] border border-wfm-surface-border p-2.5 text-xs hover:bg-wfm-surface/50 transition-colors">
                                <flux:badge size="sm" :color="$req['kind'] === 'Permiso' ? 'blue' : 'violet'">{{ $req['kind'] }}</flux:badge>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-slate-900 truncate">{{ $req['employee'] }}</p>
                                    <p class="text-slate-500">{{ $req['detail'] }} · afecta <span class="tabular-nums">{{ $req['date'] }}</span> · <span class="tabular-nums">{{ \Carbon\Carbon::parse($req['requested_at'])->diffForHumans() }}</span></p>
                                </div>
                                <a href="{{ route($req['route']) }}" wire:navigate class="inline-flex items-center gap-1 font-semibold text-[#006398] hover:underline shrink-0">
                                    Revisar <flux:icon name="chevron-right" size="xs" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Excepciones y ausencias" description="Situaciones que afectan la planificación de hoy" class="lg:col-span-2 h-full">
                @if(empty($teamExceptions))
                    <x-wfm.empty icon="check-circle" message="Sin excepciones registradas hoy." class="h-40" />
                @else
                    <ul class="max-h-80 overflow-y-auto space-y-1.5">
                        @foreach($teamExceptions as $ex)
                            <li class="rounded-[6px] border border-amber-200/70 bg-amber-50/60 dark:bg-amber-900/10 p-2.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold text-slate-900 truncate">{{ $ex['employee'] }}</p>
                                    <span class="font-mono text-slate-600 tabular-nums shrink-0">{{ $ex['range'] }}</span>
                                </div>
                                <p class="mt-0.5 font-medium text-amber-800">{{ $ex['reason'] }}</p>
                                @if(!empty($ex['remarks']))
                                    <p class="mt-0.5 text-slate-500 italic truncate" title="{{ $ex['remarks'] }}">"{{ $ex['remarks'] }}"</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-wfm.section>
        </div>
    @endif
</div>
