<x-wfm.widget title="Actividad reciente" description="Solicitudes y publicaciones recientes" icon="bolt" class="h-full">
    <div class="max-h-[220px] overflow-y-auto divide-y divide-wfm-hairline">
        @forelse ($activities as $activity)
            <div class="py-2 flex items-start gap-3">
                <span class="type-body-dense font-mono tabular-nums text-slate-400 w-10 shrink-0 mt-0.5">{{ $activity['time'] }}</span>
                <span class="type-body-dense text-slate-700 leading-tight">{{ $activity['text'] }}</span>
            </div>
        @empty
            <x-wfm.empty icon="clock" message="Sin actividad reciente" description="No hay solicitudes ni publicaciones recientes." />
        @endforelse
    </div>
</x-wfm.widget>
