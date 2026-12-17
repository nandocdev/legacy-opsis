<x-wfm.widget title="Estado de colas" :description="$this->isHistorical ? 'Datos históricos' : 'Datos en tiempo real'" icon="queue-list" :flush="true">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] border-collapse">
            <thead class="bg-wfm-canvas border-b border-wfm-hairline">
                <tr>
                    <th scope="col" class="table-wfm-head-cell text-left">Cola</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Espera</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Hablando</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Recibidas</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Atendidas</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Aband.</th>
                    <th scope="col" class="table-wfm-head-cell text-right">T. máx. espera</th>
                    <th scope="col" class="table-wfm-head-cell text-right">SL %</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-wfm-hairline bg-white">
                @forelse($queueStats as $queue)
                    @php
                        $slColor = ($queue['sl'] ?? 0) < 80 ? 'text-rose-700 bg-rose-50 border-rose-200' : (($queue['sl'] ?? 0) < 90 ? 'text-amber-700 bg-amber-50 border-amber-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200');
                    @endphp
                    <tr class="table-wfm-row-hover transition-colors">
                        <td class="table-wfm-cell font-semibold text-slate-900">{{ $queue['name'] }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ $this->isHistorical ? '—' : $queue['waiting'] }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ $this->isHistorical ? '—' : $queue['talking'] }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ number_format($queue['received'] ?? 0) }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">{{ number_format($queue['handled'] ?? 0) }}</td>
                        <td class="table-wfm-cell-numeric {{ ($queue['abandoned'] ?? 0) > 0 ? 'text-rose-700 font-semibold' : 'text-slate-700' }}">{{ number_format($queue['abandoned'] ?? 0) }}</td>
                        <td class="table-wfm-cell-numeric text-slate-700">
                            @if($this->isHistorical || $queue['name'] === 'LLAMADAS DIRECTAS / SALIENTES' || !isset($queue['lwt']))
                                —
                            @else
                                {{ sprintf('%02d:%02d', floor($queue['lwt'] / 60), $queue['lwt'] % 60) }}
                            @endif
                        </td>
                        <td class="table-wfm-cell text-right">
                            <span class="inline-flex items-center rounded border px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $slColor }}" style="border-radius:3px">
                                {{ round($queue['sl'] ?? 0, 0) }}%
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-wfm.empty icon="queue-list" message="Sin actividad de colas" description="No hay actividad de llamadas registrada para esta fecha." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-wfm.widget>
