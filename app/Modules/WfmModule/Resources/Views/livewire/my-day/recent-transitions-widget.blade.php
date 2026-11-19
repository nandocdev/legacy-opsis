<x-wfm.section title="Transiciones recientes" :description="count($d['transitions'] ?? []) . ' cambios de estado registrados'" class="h-full flex flex-col [&>div:last-child]:flex-1 [&>div:last-child]:flex [&>div:last-child]:flex-col [&>div:last-child]:min-h-0">
    <div class="min-h-[16rem] flex-1 overflow-y-auto space-y-0.5">
        @php
            $transitions = collect($d['transitions'] ?? [])->values();
            $transMaxDur = max($transitions->map(fn($t) => $t['duration'] ?? 0)->all() ?: [1]);
        @endphp
        @forelse($transitions as $idx => $t)
            @php
                $st = strtoupper(trim($t['agent_state'] ?? ''));
                $stColor = match($st) {
                    'READY' => 'bg-wfm-success',
                    'TALKING' => 'bg-wfm-info',
                    'WORK', 'ACW' => 'bg-purple-500',
                    'RESERVED' => 'bg-cyan-500',
                    'LUNCH', 'NOT_READY_LUNCH', 'NOT_READY_ALMUERZO' => 'bg-orange-400',
                    'BREAK', 'NOT_READY_BREAK', 'NOT_READY_DESCANSO' => 'bg-yellow-400',
                    'NOT READY', 'NOT_READY' => 'bg-amber-500',
                    'LOGOUT', 'OFFLINE' => 'bg-wfm-danger',
                    default => 'bg-wfm-surface-muted',
                };
                $dur = $t['duration'] ?? 0;
                $prev = $idx > 0 ? strtoupper(trim($transitions[$idx - 1]['agent_state'] ?? '')) : null;
                $isLatest = $idx === 0;
            @endphp
            <div @class([
                'flex items-center gap-2 py-1.5 px-2 rounded text-xs',
                'bg-wfm-info/5 border border-wfm-info/20' => $isLatest,
                'hover:bg-wfm-surface/50' => !$isLatest,
            ])>
                <span class="w-2 h-2 rounded-full {{ $stColor }} flex-shrink-0" aria-hidden="true"></span>
                <span class="font-mono text-wfm-surface-muted w-10 tabular-nums">{{ \Carbon\Carbon::parse($t['transition_time'])->timezone('America/Panama')->format('H:i') }}</span>
                <span class="font-medium flex-1 truncate" title="{{ $prev ? $prev . ' → ' : '' }}{{ $st }}">
                    @if($prev)
                        <span class="text-wfm-surface-muted font-normal">{{ $prev }} → </span>
                    @endif{{ $st }}
                    @if($isLatest)
                        <span class="ml-1 text-[9px] font-bold uppercase tracking-wide text-wfm-info">Actual</span>
                    @endif
                </span>
                <div class="flex items-center gap-1.5 shrink-0">
                    <div class="h-1.5 bg-wfm-surface-border/60 rounded-full w-14 overflow-hidden hidden sm:block">
                        <div class="h-full rounded-full {{ $stColor }}" style="width: {{ min(100, ($dur / $transMaxDur) * 100) }}%"></div>
                    </div>
                    <span class="font-mono text-wfm-surface-muted w-12 text-right tabular-nums">{{ $dur >= 3600 ? gmdate('H:i:s', $dur) : gmdate('i:s', $dur) }}</span>
                </div>
            </div>
        @empty
            <x-wfm.empty icon="clock" message="Sin transiciones" class="h-48" />
        @endforelse
    </div>
</x-wfm.section>
