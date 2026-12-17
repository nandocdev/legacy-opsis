<div class="space-y-4">
    <x-wfm.page-header
        :title="match($view) { 'attendance' => 'Asistencia y puntualidad', 'compliance' => 'Cumplimiento de horario', default => 'Desempeño del equipo' }"
        :description="match($view) { 'attendance' => 'Análisis de entradas, salidas y puntualidad', 'compliance' => 'Productividad, utilización y adherencia del equipo', default => 'Monitoreo consolidado de KPIs y adherencia operativa' }"
    >
        <x-slot:filters>
            <div class="flex flex-wrap items-center gap-2 w-full">
                <flux:select wire:model.live="teamId" size="sm" class="w-full sm:w-64" aria-label="Equipo">
                    <option value="">Selecciona un equipo</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                    @endforeach
                </flux:select>
                <flux:input type="date" wire:model.live="selectedDate" size="sm" class="w-full sm:w-40" aria-label="Fecha" />
                <flux:button variant="outline" size="sm" wire:click="$set('selectedDate', '{{ now()->toDateString() }}')" icon="calendar-days">Hoy</flux:button>
            </div>
        </x-slot:filters>
    </x-wfm.page-header>

    <div class="grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-3 xl:grid-cols-6">
        @if($view === 'summary' || $view === 'attendance')
            <x-wfm.kpi :value="number_format($teamTotals['absenteeism'], 1).'%' " label="Ausentismo" icon="user-minus" :color="($teamTotals['absenteeism'] ?? 0) > 5 ? 'danger' : 'success'" :comparison="($teamTotals['absent_count'] ?? 0).' ausencias' . (($teamTotals['exception_count'] ?? 0) > 0 ? ' · +'.$teamTotals['exception_count'].' exc.' : '')" />
        @endif
        @if($view === 'summary' || $view === 'compliance')
            <x-wfm.kpi :value="number_format($teamTotals['utilization'], 1).'%' " label="Utilización" icon="bolt" :color="$teamTotals['utilization'] >= 80 ? 'success' : 'warning'" />
            <x-wfm.kpi :value="number_format($teamTotals['productivity'], 1).'%' " label="Productividad" icon="chart-bar" :color="$teamTotals['productivity'] >= 85 ? 'success' : 'warning'" />
        @endif
        <x-wfm.kpi :value="$this->formatMinutes($teamTotals['total_productive'])" label="T. productivo" icon="clock" />
        @if($view === 'summary' || $view === 'compliance')
            <x-wfm.kpi :value="$this->formatMinutes($teamTotals['total_connected'])" label="Conexión total" icon="link" />
            <x-wfm.kpi :value="number_format($teamTotals['total_calls'])" label="Llamadas" icon="phone" />
        @endif
    </div>

    <x-wfm.widget title="Detalle por operador" description="Métricas individuales del equipo" icon="users" :flush="true">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] border-collapse">
                <thead class="bg-wfm-canvas border-b border-wfm-hairline">
                    <tr>
                        <th scope="col" class="table-wfm-head-cell text-left">
                            <button type="button" wire:click="sortBy('operator')" class="inline-flex items-center gap-1 hover:text-slate-800">
                                Operador <span class="text-slate-400">{{ $sortField === 'operator' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</span>
                            </button>
                        </th>
                        @if($view === 'summary' || $view === 'attendance')
                            <th scope="col" class="table-wfm-head-cell text-left">Entrada (Real)</th>
                            <th scope="col" class="table-wfm-head-cell text-left">Estado</th>
                        @endif
                        @if($view === 'summary' || $view === 'compliance')
                            <th scope="col" class="table-wfm-head-cell text-left">TP / TC</th>
                            <th scope="col" class="table-wfm-head-cell text-right">
                                <button type="button" wire:click="sortBy('productivity')" class="inline-flex items-center gap-1 hover:text-slate-800 ml-auto">
                                    Productividad <span class="text-slate-400">{{ $sortField === 'productivity' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</span>
                                </button>
                            </th>
                            <th scope="col" class="table-wfm-head-cell text-right">
                                <button type="button" wire:click="sortBy('utilization')" class="inline-flex items-center gap-1 hover:text-slate-800 ml-auto">
                                    Utilización WFM <span class="text-slate-400">{{ $sortField === 'utilization' ? ($sortDirection === 'asc' ? '↑' : '↓') : '' }}</span>
                                </button>
                            </th>
                        @endif
                        @if($view === 'summary' || $view === 'attendance')
                            <th scope="col" class="table-wfm-head-cell text-right">Logout</th>
                        @endif
                        <th scope="col" class="table-wfm-head-cell text-right">Detalle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wfm-hairline bg-white">
                    @forelse($teamPerformance as $row)
                        @php
                            $metrics = $row['performance']['metrics'];
                            $attendance = $row['performance']['attendance'];
                            $statusLabel = $attendance['status'] === 'excepción' ? ($attendance['exception_reason'] ?? 'EXCEPCIÓN') : strtoupper($attendance['status']);
                            $statusClass = match ($attendance['status']) {
                                'a_tiempo' => 'badge-wfm-adherente',
                                'tardanza' => 'badge-wfm-pausa',
                                'ausente' => 'badge-wfm-no-adherente',
                                'excepción' => 'badge-wfm-info',
                                default => 'badge-wfm-neutral',
                            };
                            $productivity = $metrics['productivity_percentage'];
                            $utilization = $metrics['utilization_percentage'] ?? 0;
                        @endphp
                        <tr class="table-wfm-row-hover transition-colors">
                            <td class="table-wfm-cell">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <flux:avatar size="sm" :name="$row['employee']['full_name']" />
                                    <div class="min-w-0">
                                        <p class="type-body-dense font-semibold text-slate-900 truncate">{{ $row['employee']['full_name'] }}</p>
                                        <p class="text-[10px] text-slate-500 uppercase tracking-wider">Agente</p>
                                    </div>
                                </div>
                            </td>

                            @if($view === 'summary' || $view === 'attendance')
                                <td class="table-wfm-cell text-slate-700">
                                    <div class="flex flex-col">
                                        <span class="font-semibold tabular-nums">{{ $attendance['actual_entry'] ?: '--:--' }}</span>
                                        <span class="text-[10px] text-slate-400">P: {{ $attendance['scheduled_entry'] ?: '--:--' }}</span>
                                    </div>
                                </td>
                                <td class="table-wfm-cell"><span class="{{ $statusClass }}">{{ $statusLabel }}</span></td>
                            @endif

                            @if($view === 'summary' || $view === 'compliance')
                                <td class="table-wfm-cell">
                                    <div class="min-w-[140px]">
                                        <div class="flex justify-between type-body-dense text-slate-500 mb-1">
                                            <span>TP {{ $this->formatMinutes($metrics['total_productive_minutes']) }}</span>
                                            <span>TC {{ $this->formatMinutes($metrics['total_connected_minutes']) }}</span>
                                        </div>
                                        <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-wfm-operational rounded-full" style="width: {{ min(100, max(0, $productivity)) }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-wfm-cell-numeric {{ $productivity >= 85 ? 'text-emerald-700' : ($productivity >= 75 ? 'text-amber-700' : 'text-rose-700') }} font-semibold">{{ number_format($productivity, 1) }}%</td>
                                <td class="table-wfm-cell-numeric {{ $utilization >= 90 ? 'text-emerald-700' : ($utilization >= 80 ? 'text-amber-700' : 'text-rose-700') }} font-semibold">{{ number_format($utilization, 1) }}%</td>
                            @endif

                            @if($view === 'summary' || $view === 'attendance')
                                <td class="table-wfm-cell-numeric {{ ($metrics['total_logout_minutes'] ?? 0) > 30 ? 'text-rose-700 font-semibold' : 'text-slate-700' }}">{{ $this->formatMinutes($metrics['total_logout_minutes']) }}</td>
                            @endif

                            <td class="table-wfm-cell text-right">
                                <flux:button size="xs" variant="ghost" icon="chart-bar"
                                    href="{{ route('operations.performance', ['employeeId' => $row['employee']['id'], 'date' => $selectedDate]) }}"
                                    wire:navigate aria-label="Ver desempeño" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-wfm.empty icon="magnifying-glass" message="Sin registros de desempeño" description="No se encontraron datos para los filtros seleccionados." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-wfm.widget>
</div>
