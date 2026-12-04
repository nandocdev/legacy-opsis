<div class="space-y-4">
    <x-wfm.page-header
        :title="'Rendimiento de colas'"
        :description="$selectedQueue ? 'Monitoreo '.$selectedQueue->name.' — '.\Carbon\Carbon::parse($date)->format('d/m/Y') : 'Resumen de rendimiento por cola — '.\Carbon\Carbon::parse($date)->format('d/m/Y')"
    >
        <x-slot:actions>
            <x-wfm.tour-button :tour="'operations.queue-performance'" />
        </x-slot:actions>
        <x-slot:filters>
            <div class="flex flex-wrap items-center gap-2 w-full">
                <flux:select wire:model.live="queueId" size="sm" class="w-full sm:w-56" aria-label="Cola">
                    <option value="">Todas las colas</option>
                    @foreach($queues as $queue)
                        <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                    @endforeach
                </flux:select>
                <flux:input type="date" wire:model.live="date" size="sm" class="w-full sm:w-40" aria-label="Fecha" />
            </div>
        </x-slot:filters>
    </x-wfm.page-header>

    @php
        $slCount = $stats->sum('sl_count');
        $slPct = $totalOffered > 0 ? round(($slCount / $totalOffered) * 100, 1) : 0;
        $abandonPct = $totalOffered > 0 ? round(($totalAbandoned / $totalOffered) * 100, 1) : 0;
    @endphp

    <div data-tour="queue-performance-kpis" class="grid grid-cols-2 gap-2.5 sm:gap-3 xl:grid-cols-4">
        <x-wfm.kpi :value="number_format($totalOffered)" label="Ofrecidas" icon="phone-arrow-up-right" />
        <x-wfm.kpi :value="number_format($totalHandled)" label="Atendidas" icon="check-circle" color="success" />
        <x-wfm.kpi :value="number_format($totalAbandoned)" label="Abandonadas" icon="x-circle" :comparison="$totalOffered > 0 ? $abandonPct.'% abandono' : null" :color="$totalAbandoned > 0 ? 'danger' : 'default'" />
        <x-wfm.kpi :value="$slPct.'%'" label="SLA promedio" icon="clock" :color="$slPct >= 90 ? 'success' : ($slPct >= 80 ? 'warning' : 'danger')" />
    </div>

    @if($selectedQueue)
        @php $realtime = $realtimeStats->firstWhere('csq_name', $selectedQueue->name); @endphp
        @if($realtime)
            <x-wfm.widget title="Estado en tiempo real" :description="$selectedQueue->name" icon="signal">
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 xl:grid-cols-7">
                    <x-wfm.kpi :value="(string) $realtime->agents_logged_on" label="Agentes conectados" />
                    <x-wfm.kpi :value="(string) $realtime->agents_talking" label="Hablando" color="info" />
                    <x-wfm.kpi :value="(string) $realtime->agents_ready" label="Disponibles" color="success" />
                    <x-wfm.kpi :value="(string) $realtime->agents_not_ready" label="No disponibles" color="warning" />
                    <x-wfm.kpi :value="(string) $realtime->agents_after_call_work" label="ACW" />
                    <x-wfm.kpi :value="(string) $realtime->calls_waiting" label="En espera" :color="$realtime->calls_waiting > 0 ? 'danger' : 'default'" />
                    <x-wfm.kpi :value="number_format($realtime->service_level_long_term, 1).'%' " label="SLA tiempo real" :color="$realtime->service_level_long_term < 80 ? 'danger' : ($realtime->service_level_long_term < 90 ? 'warning' : 'success')" />
                </div>
            </x-wfm.widget>
        @else
            <x-wfm.widget title="Estado en tiempo real" icon="signal">
                <x-wfm.empty icon="signal" message="Sin datos en tiempo real" description="No hay datos en tiempo real disponibles para esta cola." />
            </x-wfm.widget>
        @endif
    @endif

    <x-wfm.widget title="Detalle por cola" description="Métricas de servicio y eficiencia" icon="table-cells" :flush="true">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse">
                <thead class="bg-wfm-canvas border-b border-wfm-hairline">
                    <tr>
                        <th scope="col" class="table-wfm-head-cell text-left">Cola</th>
                        <th scope="col" class="table-wfm-head-cell text-right">Ofrecidas</th>
                        <th scope="col" class="table-wfm-head-cell text-right">Atendidas</th>
                        <th scope="col" class="table-wfm-head-cell text-right">Abandono %</th>
                        <th scope="col" class="table-wfm-head-cell text-right">SLA (20s)</th>
                        <th scope="col" class="table-wfm-head-cell text-right">ASA</th>
                        <th scope="col" class="table-wfm-head-cell text-right">AHT real</th>
                        <th scope="col" class="table-wfm-head-cell text-right">Meta AHT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-wfm-hairline bg-white">
                    @forelse($stats as $s)
                        @php
                            $abandonPct = $s->total_offered > 0 ? ($s->abandoned / $s->total_offered) * 100 : 0;
                            $rowSlPct = $s->total_offered > 0 ? ($s->sl_count / $s->total_offered) * 100 : 0;
                        @endphp
                        <tr class="table-wfm-row-hover transition-colors">
                            <td class="table-wfm-cell font-semibold text-slate-900">{{ $s->queue_name }}</td>
                            <td class="table-wfm-cell-numeric text-slate-700">{{ number_format($s->total_offered) }}</td>
                            <td class="table-wfm-cell-numeric text-emerald-700 font-semibold">{{ number_format($s->handled) }}</td>
                            <td class="table-wfm-cell-numeric {{ $abandonPct > 10 ? 'text-rose-700 font-semibold' : 'text-slate-700' }}">{{ number_format($abandonPct, 1) }}%</td>
                            <td class="table-wfm-cell text-right">
                                <span class="inline-flex items-center rounded border px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $rowSlPct < 80 ? 'text-rose-700 bg-rose-50 border-rose-200' : ($rowSlPct < 90 ? 'text-amber-700 bg-amber-50 border-amber-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200') }}" style="border-radius:3px">
                                    {{ number_format($rowSlPct, 1) }}%
                                </span>
                            </td>
                            <td class="table-wfm-cell-numeric text-slate-700">{{ $s->avg_asa !== null ? sprintf('%02d:%02d', floor($s->avg_asa / 60), $s->avg_asa % 60) : '—' }}</td>
                            <td class="table-wfm-cell-numeric {{ $s->avg_aht > $s->aht_goal ? 'text-amber-700 font-semibold' : 'text-slate-700' }}">{{ $s->avg_aht !== null ? sprintf('%02d:%02d', floor($s->avg_aht / 60), $s->avg_aht % 60) : '—' }}</td>
                            <td class="table-wfm-cell-numeric text-slate-400">{{ $s->aht_goal ? sprintf('%02d:%02d', floor($s->aht_goal / 60), $s->aht_goal % 60) : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-wfm.empty icon="queue-list" message="Sin registros" description="No se encontraron registros para esta fecha." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-wfm.widget>
</div>
