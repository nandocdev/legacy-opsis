<x-wfm.widget title="Notificaciones" description="Avisos operativos relevantes" icon="bell" class="h-full" wire:poll.120s>
    <div class="max-h-[220px] overflow-y-auto divide-y divide-wfm-hairline">
        @forelse ($notifications as $n)
            <div class="py-2 flex items-start gap-3">
                <flux:icon name="{{ $n['icon'] }}" class="w-4 h-4 mt-0.5 text-slate-400 shrink-0" aria-hidden="true" />
                <div class="min-w-0 flex-1">
                    <p class="type-body-dense font-medium text-slate-800">{{ $n['text'] }}</p>
                    <span class="type-body-dense text-slate-500">{{ $n['time'] }}</span>
                </div>
            </div>
        @empty
            <x-wfm.empty icon="bell" message="Sin notificaciones" description="No hay notificaciones operativas para mostrar." />
        @endforelse
    </div>
</x-wfm.widget>
