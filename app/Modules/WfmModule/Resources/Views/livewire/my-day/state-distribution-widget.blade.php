<div class="contents">
@if(!$isHistorical)
    <x-wfm.section title="Distribución de estados" description="Cómo se ha repartido tu tiempo conectado" class="h-full">
        <div class="space-y-2 text-xs">
            @foreach([['Disponible', $d['ready'] ?? 0, 'bg-wfm-success'], ['En llamada', $d['talk'] ?? 0, 'bg-wfm-info'],
                      ['Trabajo posterior', $d['acw'] ?? 0, 'bg-purple-500'], ['Reservado', $d['reserved'] ?? 0, 'bg-cyan-500'],
                      ['Almuerzo', $d['lunch'] ?? 0, 'bg-orange-400'], ['Descanso', $d['break'] ?? 0, 'bg-yellow-400'],
                      ['No disponible', $d['not_ready'] ?? 0, 'bg-amber-500'], ['Desconectado', $d['offline'] ?? 0, 'bg-wfm-danger']] as [$label, $seconds, $color])
                @php
                    $pct = ($d['total_seconds'] ?? 1) > 0 ? round(($seconds / max($d['total_seconds'], 1)) * 100, 1) : 0;
                @endphp
                <div class="flex items-center gap-2 p-1.5 bg-wfm-surface rounded">
                    <span class="w-28 shrink-0 text-wfm-navy-700 font-medium truncate" title="{{ $label }}">{{ $label }}</span>
                    <div class="flex-1 h-2 bg-wfm-surface-border rounded-full overflow-hidden" role="img" aria-label="{{ $label }}: {{ $pct }}%">
                        <div class="h-full rounded-full {{ $color }}" style="width: {{ $pct }}%"></div>
                    </div>
                    <span class="font-mono text-wfm-navy-700 w-16 text-right tabular-nums">{{ gmdate('H:i:s', $seconds) }}</span>
                    <span class="text-wfm-surface-muted w-12 text-right tabular-nums">{{ $pct }}%</span>
                </div>
            @endforeach
        </div>

        {{-- Composición del tiempo de atención (AHT) --}}
        @php
            $aht = $d['avg_handle_time'] ?? 0;
            $att = $d['avg_talk_time'] ?? 0;
            $acw = $d['avg_acw_time'] ?? 0;
            $hold = max(0, $aht - $att - $acw);
        @endphp
        @if($aht > 0)
            <div class="mt-3 border-t border-wfm-surface-border pt-3">
                <div class="flex items-end justify-between mb-2">
                    <div class="text-2xl font-bold font-mono leading-none tabular-nums">{{ number_format($aht, 1) }}s</div>
                    <div class="text-xs text-wfm-surface-muted">Tiempo medio por atención</div>
                </div>
                @php
                    $pctAtt = ($att / $aht) * 100;
                    $pctAcw = ($acw / $aht) * 100;
                    $pctHold = ($hold / $aht) * 100;
                @endphp
                <div class="flex h-4 rounded-md overflow-hidden bg-wfm-surface border border-wfm-surface-border" role="img" aria-label="Composición: habla {{ round($pctAtt) }}%, trabajo posterior {{ round($pctAcw) }}%">
                    <div class="bg-wfm-info h-full" style="width: {{ $pctAtt }}%" title="Habla: {{ number_format($att, 1) }}s"></div>
                    <div class="bg-purple-500 h-full" style="width: {{ $pctAcw }}%" title="Trabajo posterior: {{ number_format($acw, 1) }}s"></div>
                    @if($hold > 0)
                        <div class="bg-amber-400 h-full" style="width: {{ $pctHold }}%" title="Espera: {{ number_format($hold, 1) }}s"></div>
                    @endif
                </div>
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-wfm-surface-muted">
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-wfm-info"></span>Habla <strong class="font-mono text-wfm-navy-700 tabular-nums">{{ number_format($att, 1) }}s</strong> ({{ round($pctAtt) }}%)</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-purple-500"></span>Trabajo posterior <strong class="font-mono text-wfm-navy-700 tabular-nums">{{ number_format($acw, 1) }}s</strong> ({{ round($pctAcw) }}%)</span>
                    @if($hold > 0)
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-amber-400"></span>Espera <strong class="font-mono text-wfm-navy-700 tabular-nums">{{ number_format($hold, 1) }}s</strong> ({{ round($pctHold) }}%)</span>
                    @endif
                </div>
            </div>
        @else
            <p class="mt-3 text-[11px] text-wfm-surface-muted border-t border-wfm-surface-border pt-2">Aún sin atenciones registradas para componer el tiempo medio.</p>
        @endif
    </x-wfm.section>
@endif
</div>
