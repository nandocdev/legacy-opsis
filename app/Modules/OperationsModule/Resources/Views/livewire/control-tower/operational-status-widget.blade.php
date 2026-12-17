<x-wfm.widget title="Estado operativo" description="Distribución actual de agentes conectados" icon="signal" wire:poll.60s>
    @php
        $totalConnected = max(1, (int) $total);
    @endphp

    <div class="space-y-3">
        <div class="flex h-3 overflow-hidden rounded-full border border-wfm-hairline bg-wfm-soft" role="img" aria-label="Distribución de estados operativos">
            @foreach ($statuses as $status)
                @if($status['count'] > 0)
                    <div class="{{ $status['color'] }}" style="width: {{ max(($status['count'] / $totalConnected) * 100, 0) }}%" title="{{ $status['label'] }}: {{ $status['count'] }}"></div>
                @endif
            @endforeach
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach ($statuses as $status)
                <div class="flex items-center justify-between gap-2 rounded border border-wfm-hairline px-2.5 py-2" style="border-radius:4px">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="h-2.5 w-2.5 rounded-sm shrink-0 {{ $status['color'] }}" aria-hidden="true"></span>
                        <span class="type-body-dense text-slate-700 truncate">{{ $status['label'] }}</span>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="type-data text-slate-900">{{ $status['count'] }}</span>
                        <span class="type-body-dense text-slate-400 ml-1">{{ $status['pct'] }}%</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex items-center justify-between border-t border-wfm-hairline pt-2.5 text-xs text-slate-500">
            <span>Total conectados: <strong class="text-slate-800 tabular-nums">{{ $total }}</strong></span>
            <span>Fuera de línea: <strong class="text-slate-800 tabular-nums">{{ $offlineCount }}</strong></span>
        </div>
    </div>
</x-wfm.widget>
