<x-wfm.widget title="Colas en tiempo real" description="Volumen, atención, abandono y SLA por cola" icon="queue-list" :flush="true" wire:poll.60s>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] border-collapse">
            <thead>
                <tr class="border-b border-wfm-hairline bg-wfm-canvas">
                    <th scope="col" class="table-wfm-head-cell text-left">Cola</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Recibidas</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Atendidas</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Abandonadas</th>
                    <th scope="col" class="table-wfm-head-cell text-right">En espera</th>
                    <th scope="col" class="table-wfm-head-cell text-right">AHT</th>
                    <th scope="col" class="table-wfm-head-cell text-right">T. Aband.</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Máx. espera</th>
                    <th scope="col" class="table-wfm-head-cell text-right">SLA</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-wfm-hairline bg-white">
                @forelse ($queues as $queue)
                    @php
                        $slaClass = $queue['sla'] >= 90 ? 'text-emerald-700' : ($queue['sla'] >= 80 ? 'text-amber-700' : 'text-rose-700');
                        $slaBg = $queue['sla'] >= 90 ? 'bg-emerald-50 border-emerald-200' : ($queue['sla'] >= 80 ? 'bg-amber-50 border-amber-200' : 'bg-rose-50 border-rose-200');
                    @endphp
                    <tr class="table-wfm-row-hover transition-colors">
                        <td class="table-wfm-cell font-semibold text-slate-900">{{ $queue['name'] }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ number_format($queue['recibidas']) }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ number_format($queue['atendidas']) }}</td>
                        <td class="table-wfm-cell-numeric {{ $queue['abandonadas'] > 0 ? 'text-rose-700 font-semibold' : 'text-slate-700' }}">{{ number_format($queue['abandonadas']) }}</td>
                        <td class="table-wfm-cell-numeric {{ $queue['espera'] > 0 ? 'text-amber-700 font-semibold' : 'text-slate-700' }}">{{ number_format($queue['espera']) }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ $queue['aht'] !== null ? gmdate('i:s', (int) $queue['aht']) : '—' }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ $queue['tmo_abandono'] !== null ? gmdate('i:s', (int) $queue['tmo_abandono']) : '—' }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ $queue['max_espera'] > 0 ? gmdate('i:s', (int) $queue['max_espera']) : '—' }}</td>
                        <td class="table-wfm-cell text-right">
                            <span class="inline-flex items-center rounded border px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $slaBg }} {{ $slaClass }}" style="border-radius:3px">
                                {{ number_format($queue['sla'], 1) }}%
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-wfm.empty icon="queue-list" message="Sin datos de colas" description="No hay actividad de colas para la fecha seleccionada." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-wfm.widget>
