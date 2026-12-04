<x-wfm.widget title="Timeline del día" description="Eventos operativos registrados" icon="clock" class="h-full">
    <div class="max-h-[220px] overflow-y-auto pr-1">
        <div class="relative border-l border-wfm-hairline ml-2 space-y-3">
            @forelse ($events as $event)
                @php
                    $dot = match ($event['type']) {
                        'critical' => 'bg-rose-500',
                        'warning' => 'bg-amber-500',
                        'success' => 'bg-emerald-500',
                        'info' => 'bg-slate-400',
                        default => 'bg-wfm-operational',
                    };
                    $typeLabel = match ($event['type']) {
                        'critical' => 'Crítico',
                        'warning' => 'Advertencia',
                        'success' => 'Éxito',
                        'info' => 'Info',
                        default => 'Evento',
                    };
                @endphp
                <div class="relative pl-4">
                    <span class="absolute -left-[5px] top-1.5 h-2.5 w-2.5 rounded-full ring-2 ring-white {{ $dot }}" aria-hidden="true"></span>
                    <div class="flex flex-col gap-0.5">
                        <div class="flex items-center gap-2">
                            <span class="type-body-dense tabular-nums font-semibold text-slate-500">{{ $event['time'] }}</span>
                            <span class="type-label-caps text-slate-400">{{ $typeLabel }}</span>
                        </div>
                        <p class="type-body-dense text-slate-800">{{ $event['title'] }}</p>
                    </div>
                </div>
            @empty
                <div class="pl-4 py-2">
                    <p class="type-body-dense text-slate-500">Sin eventos operativos registrados para la fecha.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-wfm.widget>
