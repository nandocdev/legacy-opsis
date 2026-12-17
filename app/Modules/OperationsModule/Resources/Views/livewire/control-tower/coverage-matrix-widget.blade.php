<x-wfm.widget title="Cobertura por intervalo" description="Requerido vs disponible neto por hora" icon="table-cells" :flush="true" wire:poll.60s>
    <x-slot:actions>
        <div class="hidden sm:flex items-center gap-2 type-body-dense text-slate-500">
            <span>Prog: <strong class="text-slate-700 tabular-nums">{{ $totalScheduled - $totalAbsences }}</strong></span>
            <span>Base: <strong class="tabular-nums">{{ $totalScheduled }}</strong></span>
            <span class="text-rose-600 tabular-nums">-{{ $totalAbsences }}</span>
        </div>
    </x-slot:actions>

    <div class="overflow-x-auto max-h-[340px]">
        <table class="w-full min-w-[360px] border-collapse">
            <thead class="sticky top-0 z-10 bg-wfm-canvas">
                <tr class="border-b border-wfm-hairline">
                    <th scope="col" class="table-wfm-head-cell text-left">Hora</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Req</th>
                    <th scope="col" class="table-wfm-head-cell text-right" title="Programado neto (base - ausencias)">Prog</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Gap</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-wfm-hairline bg-white">
                @forelse ($rows as $row)
                    @php
                        $gapClass = $row['gap'] < 0 ? 'text-rose-700 bg-rose-50/40' : ($row['gap'] == 0 ? 'text-emerald-700 bg-emerald-50/30' : 'text-slate-700');
                        $gapBadge = $row['gap'] < 0 ? 'Déficit' : ($row['gap'] == 0 ? 'En meta' : 'Superávit');
                    @endphp
                    <tr class="table-wfm-row-hover transition-colors {{ $gapClass }}"
                        title="Base: {{ $row['programmed_raw'] }} | Ausencias: {{ $row['ausentes'] }} | Almuerzo: {{ $row['almuerzo'] }} | Descanso: {{ $row['descanso'] }} | Intradía: {{ $row['intradia'] }}">
                        <td class="table-wfm-cell font-medium text-slate-800 tabular-nums">{{ $row['hour'] }}</td>
                        <td class="table-wfm-cell-numeric text-slate-600">{{ $row['req'] }}</td>
                        <td class="table-wfm-cell text-right">
                            <span class="type-data text-slate-900">{{ $row['prog'] }}</span>
                            @if ($row['programmed_raw'] > $row['prog'])
                                <span class="type-body-dense text-slate-400 ml-1">({{ $row['programmed_raw'] }})</span>
                            @endif
                        </td>
                        <td class="table-wfm-cell text-right">
                            <span class="inline-flex items-center gap-1 type-data {{ $row['gap'] < 0 ? 'text-rose-700' : ($row['gap'] == 0 ? 'text-emerald-700' : 'text-slate-700') }}">
                                <span>{{ $row['gap'] > 0 ? '+' : '' }}{{ $row['gap'] }}</span>
                                <span class="sr-only">{{ $gapBadge }}</span>
                                @if ($row['gap'] < 0)
                                    <flux:icon name="arrow-trending-down" class="h-3.5 w-3.5" aria-hidden="true" />
                                @elseif ($row['gap'] == 0)
                                    <flux:icon name="check" class="h-3.5 w-3.5" aria-hidden="true" />
                                @endif
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-wfm.empty icon="table-cells" message="Sin datos de cobertura" description="No hay asignaciones para calcular la cobertura del intervalo." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-slot:footer>
        <div class="flex flex-wrap items-center gap-3 type-body-dense text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-emerald-500" aria-hidden="true"></span>En meta/superávit</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-rose-500" aria-hidden="true"></span>Déficit</span>
            <span class="text-slate-400">Tooltip por fila incluye desglose.</span>
        </div>
    </x-slot:footer>
</x-wfm.widget>
