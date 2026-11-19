<div class="contents">
@if(!empty($d['not_ready_by_reason']) && count($d['not_ready_by_reason']) > 0)
    @php
        $nrTotal = max(array_sum($d['not_ready_by_reason']), 1);
        $nrColors = ['bg-amber-400', 'bg-blue-400', 'bg-green-400', 'bg-rose-400', 'bg-violet-400', 'bg-gray-400'];
        $nrIdx = 0;
    @endphp
    <x-wfm.section title="Estados no disponibles" :description="gmdate('H:i:s', array_sum($d['not_ready_by_reason'])) . ' fuera de disponibilidad · detalle por motivo'" class="h-full flex flex-col [&>div:last-child]:flex-1 [&>div:last-child]:flex [&>div:last-child]:flex-col">
        <div class="flex flex-col gap-3">
            <div class="flex h-5 rounded-full overflow-hidden bg-wfm-surface" role="img" aria-label="Reparto de tiempo no disponible por motivo">
                @foreach($d['not_ready_by_reason'] as $reason => $secs)
                    @php $pct = ($secs / $nrTotal) * 100; @endphp
                    <div class="{{ $nrColors[$nrIdx % count($nrColors)] }}" style="width: {{ $pct }}%" title="{{ $reason === 'SIN_MOTIVO' ? 'Sin motivo' : $reason }}: {{ gmdate('H:i:s', $secs) }}"></div>
                    @php $nrIdx++; @endphp
                @endforeach
            </div>
            <div class="space-y-1.5 text-xs">
                @php $nrIdx = 0; @endphp
                @foreach($d['not_ready_by_reason'] as $reason => $secs)
                    @php $pct = round(($secs / $nrTotal) * 100, 1); @endphp
                    <div class="flex items-center gap-2 p-1.5 bg-wfm-surface rounded">
                        <span class="w-2.5 h-2.5 rounded-sm shrink-0 {{ $nrColors[$nrIdx % count($nrColors)] }}"></span>
                        <span class="flex-1 font-medium text-wfm-navy-700 truncate" title="{{ $reason === 'SIN_MOTIVO' ? 'Sin motivo' : $reason }}">{{ $reason === 'SIN_MOTIVO' ? 'Sin motivo' : $reason }}</span>
                        <div class="h-1.5 bg-wfm-surface-border rounded-full w-20 overflow-hidden hidden sm:block">
                            <div class="h-full rounded-full {{ $nrColors[$nrIdx % count($nrColors)] }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="font-mono text-wfm-navy-700 tabular-nums">{{ gmdate('H:i:s', $secs) }}</span>
                        <span class="text-wfm-surface-muted w-12 text-right tabular-nums">{{ $pct }}%</span>
                    </div>
                    @php $nrIdx++; @endphp
                @endforeach
            </div>
            <p class="text-[11px] text-wfm-surface-muted">Descansos y almuerzo se muestran como pausas programadas; el resto corresponde a otros motivos de no disponibilidad.</p>
        </div>
    </x-wfm.section>
@else
    <x-wfm.section title="Estados no disponibles" description="Detalle del tiempo fuera de disponibilidad por motivo" class="h-full flex flex-col [&>div:last-child]:flex-1 [&>div:last-child]:flex [&>div:last-child]:flex-col">
        <div class="grid flex-1 place-items-center">
            <x-wfm.empty icon="check-badge" message="Sin tiempo no disponible registrado." />
        </div>
    </x-wfm.section>
@endif
</div>
