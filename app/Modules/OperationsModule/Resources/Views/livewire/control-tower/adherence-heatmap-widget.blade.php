<x-wfm.widget title="Adherencia por equipo" description="Porcentaje de adherencia por hora y equipo" icon="squares-2x2" wire:poll.300s>
    <div class="overflow-x-auto pb-1">
        <div class="min-w-max">
            <div class="flex items-center gap-1 mb-2">
                <div class="w-40 shrink-0 type-label-caps text-slate-500">Equipo</div>
                @foreach ($hours as $h)
                    <div class="w-8 text-center type-label-caps text-slate-400">{{ sprintf('%02d', $h) }}</div>
                @endforeach
            </div>

            <div class="space-y-1" role="table" aria-label="Mapa de adherencia por equipo y hora">
                @forelse ($rows as $row)
                    <div class="flex items-center gap-1" role="row">
                        <div class="w-40 shrink-0 pr-2 leading-tight" role="rowheader" title="{{ $row['name'] }}">
                            <div class="type-body-dense font-semibold text-slate-800 truncate">{{ $row['name'] }}</div>
                            @if ($row['coordinator'])
                                <div class="text-[10px] text-slate-500 truncate">{{ $row['coordinator'] }}</div>
                            @endif
                        </div>
                        @foreach ($row['hours'] as $cell)
                            @php
                                $cellClass = $cell['value'] === null
                                    ? 'bg-slate-100 text-slate-400 border border-slate-200'
                                    : ($cell['value'] >= 85 ? 'bg-emerald-500 text-white' : ($cell['value'] >= 70 ? 'bg-amber-400 text-slate-900' : 'bg-rose-500 text-white'));
                                $label = $cell['value'] === null ? 'Sin dato' : $cell['value'] . '%';
                            @endphp
                            <div class="w-8 h-8 rounded-sm flex items-center justify-center {{ $cellClass }}" role="cell"
                                title="{{ $row['name'] }} {{ sprintf('%02d:00', $cell['hour']) }}: {{ $label }}"
                                aria-label="{{ $row['name'] }} {{ sprintf('%02d:00', $cell['hour']) }} {{ $label }}">
                                <span class="text-[10px] font-bold tabular-nums">{{ $cell['value'] === null ? '—' : number_format($cell['value'], 0) }}</span>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <x-wfm.empty icon="squares-2x2" message="Sin datos de adherencia" description="No hay equipos o métricas disponibles para la fecha seleccionada." />
                @endforelse
            </div>
        </div>
    </div>

    <x-slot:footer>
        <div class="flex flex-wrap items-center gap-4 type-body-dense text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>≥85% Adherente</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-400" aria-hidden="true"></span>70-84% Advertencia</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500" aria-hidden="true"></span>&lt;70% Crítico</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-200 border border-slate-300" aria-hidden="true"></span>Sin dato</span>
        </div>
    </x-slot:footer>
</x-wfm.widget>
