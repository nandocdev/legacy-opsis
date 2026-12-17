<div wire:poll.15s>
    <x-wfm.widget title="Tiempo real" description="Estado actual y actividad planificada" icon="signal">
        <x-slot:actions>
            <span class="badge-wfm-{{ ($adherence->color ?? '') === 'green' ? 'adherente' : (($adherence->color ?? '') === 'red' ? 'no-adherente' : 'neutral') }}">
                {{ $adherence->label ?? 'Sin estado' }}
            </span>
        </x-slot:actions>

        <div class="flex items-center gap-3">
            <div class="h-11 w-11 rounded flex items-center justify-center shrink-0" style="border-radius:6px; background-color: {{ ($realtime->color_hex ?? '#64748b') . '1A' }}; border: 1px solid {{ ($realtime->color_hex ?? '#64748b') . '40' }}">
                <flux:icon name="user-circle" class="h-6 w-6" style="color: {{ $realtime->color_hex ?? '#64748b' }}" />
            </div>
            <div class="min-w-0 flex-1">
                <p class="type-headline-md text-slate-900 truncate">{{ $realtime->display_name ?? 'Desconectado' }}</p>
                <p class="type-body-dense text-slate-500 tabular-nums">
                    {{ ($realtime->last_changed_at ?? null) ? \Carbon\Carbon::parse($realtime->last_changed_at)->diffForHumans() : 'Sin actividad reciente' }}
                </p>
            </div>
        </div>

        <div class="mt-3 pt-3 border-t border-wfm-hairline space-y-1">
            <div class="flex items-center justify-between gap-2">
                <span class="type-label-caps text-slate-500">Actividad planificada</span>
                <span class="type-body-dense tabular-nums text-slate-500">{{ now()->format('H:i') }}</span>
            </div>
            <p class="type-body-dense font-semibold text-slate-800">{{ $expected['label'] ?? 'Sin actividad' }}</p>
            <p class="type-body-dense text-slate-500">{{ $adherence->description ?? '' }}</p>
        </div>
    </x-wfm.widget>
</div>
