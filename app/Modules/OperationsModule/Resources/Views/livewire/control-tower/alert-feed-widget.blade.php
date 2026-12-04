<x-wfm.widget title="Alertas operativas" description="Excepciones y condiciones que requieren atención" icon="bell-alert">
    <div class="space-y-2" role="list" aria-label="Alertas operativas">
        @forelse ($alerts as $alert)
            @php
                $styles = match ($alert['level']) {
                    'critical' => 'border-rose-200 bg-rose-50/70 text-rose-800',
                    'warning' => 'border-amber-200 bg-amber-50/70 text-amber-800',
                    default => 'border-emerald-200 bg-emerald-50/70 text-emerald-800',
                };
                $iconClass = match ($alert['level']) {
                    'critical' => 'text-rose-600',
                    'warning' => 'text-amber-600',
                    default => 'text-emerald-600',
                };
                $levelLabel = match ($alert['level']) {
                    'critical' => 'Crítico',
                    'warning' => 'Atención',
                    default => 'Normal',
                };
            @endphp
            <div class="flex items-start gap-2.5 rounded border px-3 py-2 {{ $styles }}" style="border-radius:4px" role="listitem">
                <flux:icon name="{{ $alert['icon'] }}" class="mt-0.5 h-4 w-4 shrink-0 {{ $iconClass }}" aria-hidden="true" />
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="type-label-caps {{ $iconClass }}">{{ $levelLabel }}</span>
                        <span class="type-body-dense font-semibold text-slate-800">{{ $alert['category'] }}</span>
                    </div>
                    <p class="type-body-dense text-slate-700 mt-0.5">{{ $alert['message'] }}</p>
                </div>
            </div>
        @empty
            <x-wfm.empty icon="check-circle" message="Sin alertas activas" description="La operación no reporta excepciones en este momento." />
        @endforelse
    </div>
</x-wfm.widget>
