@php
    $stateDot = match(strtoupper($d['current_state'] ?? '')) {
        'READY' => 'bg-wfm-success animate-pulse',
        'TALKING' => 'bg-wfm-info animate-pulse',
        'WORK', 'ACW', 'RESERVED' => 'bg-purple-500 animate-pulse',
        'NOT_READY', 'NOT READY' => 'bg-amber-500',
        'LUNCH', 'NOT_READY_LUNCH', 'NOT_READY_ALMUERZO' => 'bg-orange-400',
        'BREAK', 'NOT_READY_BREAK', 'NOT_READY_DESCANSO' => 'bg-yellow-400',
        'LOGOUT', 'OFFLINE', 'HISTORICAL' => 'bg-wfm-danger',
        default => 'bg-wfm-surface-muted',
    };

    $hasSchedule = ($d['scheduled_entry'] ?? '--:--') !== '--:--' && ($d['scheduled_end'] ?? '--:--') !== '--:--';
    $progPct = null; $remainingLabel = '—';
    if ($hasSchedule) {
        try {
            $sMin = \Carbon\Carbon::parse($d['scheduled_entry'])->hour * 60 + \Carbon\Carbon::parse($d['scheduled_entry'])->minute;
            $eMin = \Carbon\Carbon::parse($d['scheduled_end'])->hour * 60 + \Carbon\Carbon::parse($d['scheduled_end'])->minute;
            if ($eMin <= $sMin) { $eMin += 24 * 60; }
            $span = max($eMin - $sMin, 1);
            if ($isToday) {
                $nMin = now()->hour * 60 + now()->minute;
                $progPct = max(0, min(100, (($nMin - $sMin) / $span) * 100));
                $remMin = $eMin - $nMin;
                $remainingLabel = $remMin > 0 ? gmdate('H:i', $remMin * 60) . ' restantes' : 'Jornada completada';
            } else {
                $progPct = 100;
                $remainingLabel = $selDate->isPast() ? 'Jornada cerrada' : 'Jornada programada';
            }
            // Marcadores de pausas programadas (% sobre el turno)
            $marks = [];
            foreach ([['lunch_start', 'lunch_end', 'bg-orange-400'], ['break_start', 'break_end', 'bg-yellow-400']] as [$ks, $ke, $cls]) {
                if (!empty($d[$ks])) {
                    try {
                        $mS = \Carbon\Carbon::parse($d[$ks])->hour * 60 + \Carbon\Carbon::parse($d[$ks])->minute;
                        $mE = !empty($d[$ke]) ? \Carbon\Carbon::parse($d[$ke])->hour * 60 + \Carbon\Carbon::parse($d[$ke])->minute : $mS + 15;
                        $marks[] = ['l' => max(0, min(100, (($mS - $sMin) / $span) * 100)), 'w' => max(1.5, (($mE - $mS) / $span) * 100), 'c' => $cls];
                    } catch (\Throwable $th) {}
                }
            }
        } catch (\Throwable $th) { $progPct = null; }
    }
@endphp
<div class="card-wfm p-3 sm:p-4">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        {{-- Colaborador + fecha --}}
        <div class="min-w-0">
            <div class="text-sm font-bold text-wfm-navy-800 dark:text-white truncate">{{ $d['name'] }}</div>
            <div class="flex items-center gap-2 flex-wrap mt-0.5">
                <flux:text class="font-mono text-xs {{ $isToday ? 'text-wfm-info font-semibold' : 'text-wfm-surface-muted' }}">
                    {{ $selDate->locale('es')->translatedFormat('l d F Y') }}
                    @if($isToday)
                        <span class="text-[10px] bg-wfm-info/10 text-wfm-info px-1.5 py-0.5 rounded font-mono">Hoy</span>
                    @endif
                </flux:text>
                <span class="text-xs text-wfm-surface-muted truncate">{{ $d['team'] }}</span>
            </div>
        </div>

        {{-- Estado actual: jerarquía principal --}}
        <div class="flex items-center gap-2.5 rounded-[6px] border border-wfm-surface-border bg-wfm-surface px-3 py-2">
            <span class="w-3 h-3 rounded-full {{ $stateDot }}" aria-hidden="true"></span>
            <div class="min-w-0">
                <div class="text-base font-bold leading-tight text-wfm-navy-900 dark:text-white truncate">{{ $d['current_state'] }}</div>
                @if($d['reason'])
                    <div class="text-xs text-wfm-surface-muted truncate">{{ $d['reason'] }}</div>
                @else
                    <div class="text-xs {{ ($d['is_connected'] ?? false) ? 'text-wfm-success' : 'text-wfm-surface-muted' }}">
                        {{ ($d['is_connected'] ?? false) ? 'Conectado' : 'Desconectado' }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Turno programado --}}
        <div class="text-xs text-wfm-surface-muted sm:text-right tabular-nums">
            <div class="font-semibold text-wfm-navy-800 dark:text-white font-mono text-sm">
                {{ $d['scheduled_entry'] ?? '--:--' }} – {{ $d['scheduled_end'] ?? '--:--' }}
            </div>
            <div>{{ gmdate('H:i:s', $d['total_seconds'] ?? 0) }} conectado · {{ gmdate('H:i:s', $d['productive_seconds'] ?? 0) }} productivo</div>
        </div>
    </div>

    {{-- Progreso de la jornada --}}
    <div class="mt-3">
        @if($progPct !== null)
            <div class="flex items-center justify-between text-[11px] text-wfm-surface-muted mb-1">
                <span class="font-mono">{{ $d['scheduled_entry'] ?? '--:--' }}</span>
                <span class="font-medium">{{ $remainingLabel }}</span>
                <span class="font-mono">{{ $d['scheduled_end'] ?? '--:--' }}</span>
            </div>
            <div class="relative h-2 rounded-full bg-wfm-surface-border/60 overflow-visible" role="progressbar" aria-valuenow="{{ round($progPct) }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progreso de la jornada">
                <div class="absolute inset-y-0 left-0 rounded-full bg-wfm-info" style="width: {{ $progPct }}%"></div>
                @foreach($marks ?? [] as $m)
                    <span class="absolute inset-y-0 rounded-full {{ $m['c'] }}" style="left: {{ $m['l'] }}%; width: {{ $m['w'] }}%" title="Pausa programada"></span>
                @endforeach
            </div>
            <div class="mt-1 flex items-center gap-3 text-[10px] text-wfm-surface-muted">
                <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-wfm-info"></span>Avance</span>
                <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-orange-400"></span>Almuerzo</span>
                <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-yellow-400"></span>Descanso</span>
            </div>
        @else
            <p class="text-xs text-wfm-surface-muted">Sin horario programado para este día.</p>
        @endif
    </div>
</div>
