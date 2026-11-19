<div class="contents">
@if(empty($d['timeline_start']))
    <x-wfm.section title="Línea de tiempo de la jornada">
        <x-wfm.empty icon="calendar" message="Sin programación para este día." class="h-32" />
    </x-wfm.section>
@else
    @php
        $startH = (int) substr($d['timeline_start'], 0, 2);
        $endH = (int) substr($d['timeline_end'], 0, 2);
        if ($endH <= $startH) { $endH = $startH + 8; }
        $startMin = $startH * 60;
        $endMin = $endH * 60;
        $spanMin = max($endMin - $startMin, 1);
        $nowMin = $isToday ? (now()->hour * 60 + now()->minute) : null;
        $nowPct = $nowMin !== null ? max(0, min(100, (($nowMin - $startMin) / $spanMin) * 100)) : null;

        // Mapa de color único (compartido con distribución y transiciones)
        $stateColorMap = [
            'READY' => 'bg-wfm-success', 'TALKING' => 'bg-wfm-info',
            'WORK' => 'bg-purple-500', 'ACW' => 'bg-purple-500',
            'RESERVED' => 'bg-cyan-500',
            'NOT READY' => 'bg-amber-500', 'NOT_READY' => 'bg-amber-500',
            'LUNCH' => 'bg-orange-400', 'NOT_READY_LUNCH' => 'bg-orange-400', 'NOT_READY_ALMUERZO' => 'bg-orange-400',
            'BREAK' => 'bg-yellow-400', 'NOT_READY_BREAK' => 'bg-yellow-400', 'NOT_READY_DESCANSO' => 'bg-yellow-400',
            'LOGOUT' => 'bg-wfm-danger', 'OFFLINE' => 'bg-wfm-danger',
            'HISTORICAL' => 'bg-wfm-surface-muted',
        ];
        $stateLabels = [
            'TALKING' => 'En llamada', 'READY' => 'Disponible', 'WORK' => 'Trabajo posterior', 'ACW' => 'Trabajo posterior',
            'RESERVED' => 'Reservado', 'NOT READY' => 'No disponible', 'NOT_READY' => 'No disponible',
            'LUNCH' => 'Almuerzo', 'NOT_READY_LUNCH' => 'Almuerzo', 'NOT_READY_ALMUERZO' => 'Almuerzo',
            'BREAK' => 'Descanso', 'NOT_READY_BREAK' => 'Descanso', 'NOT_READY_DESCANSO' => 'Descanso',
            'LOGOUT' => 'Desconectado', 'OFFLINE' => 'Desconectado',
        ];

        // Segmentos registrados del día completo (posicionados sobre el turno)
        $segments = collect($d['transitions'] ?? [])
            ->sortBy('transition_time')
            ->filter(fn($t) => ($t['duration'] ?? 0) > 0)
            ->map(function ($t) use ($startMin, $endMin, $spanMin) {
                try {
                    $tMin = \Carbon\Carbon::parse($t['transition_time'])->hour * 60 + \Carbon\Carbon::parse($t['transition_time'])->minute;
                } catch (\Throwable $th) { return null; }
                $off = max(0, $tMin - $startMin);
                $wMin = min(($t['duration'] ?? 0) / 60, $endMin - ($startMin + $off));
                if ($wMin <= 0 || $off >= $spanMin) { return null; }
                $t['_left'] = ($off / $spanMin) * 100;
                $t['_width'] = max(0.6, ($wMin / $spanMin) * 100);
                return $t;
            })
            ->filter()
            ->values();

        // Actividades intradía programadas
        $iaBlocks = collect($d['intraday_activities'] ?? [])->map(function ($ia) use ($startMin, $spanMin) {
            try {
                $s = \Carbon\Carbon::parse($ia['start']); $e = \Carbon\Carbon::parse($ia['end']);
                $off = max(0, ($s->hour * 60 + $s->minute) - $startMin);
                $w = max(1, ((($e->hour * 60 + $e->minute) - ($s->hour * 60 + $s->minute)) / $spanMin) * 100);
                return ['name' => $ia['name'] ?? 'Actividad', 'start' => $ia['start'], 'end' => $ia['end'],
                        '_left' => ($off / $spanMin) * 100, '_width' => $w];
            } catch (\Throwable $th) { return null; }
        })->filter()->values();

        // Leyenda: solo estados presentes hoy
        $seen = [];
        $legend = [];
        foreach ($segments as $t) {
            $st = strtoupper(trim($t['agent_state'] ?? ''));
            $label = $stateLabels[$st] ?? $st;
            if (!in_array($label, $seen)) {
                $seen[] = $label;
                $legend[] = ['label' => $label, 'color' => $stateColorMap[$st] ?? 'bg-wfm-surface-muted'];
            }
        }
    @endphp
    <x-wfm.section title="Línea de tiempo de la jornada" :description="'Turno ' . $d['timeline_start'] . ' - ' . $d['timeline_end'] . ($isToday ? ' · en curso' : '')" class="h-full flex flex-col [&>div:last-child]:flex-1 [&>div:last-child]:flex [&>div:last-child]:flex-col [&>div:last-child]:justify-center">
        <x-slot:actions>
            <span class="inline-flex items-center gap-3 text-[10px] text-wfm-surface-muted">
                <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-wfm-info/30 border border-wfm-info"></span>Planificado</span>
                <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-sm bg-wfm-success"></span>Registrado</span>
            </span>
        </x-slot:actions>

        <div class="overflow-x-auto touch-scroll pb-1">
            <div class="relative min-w-[520px] sm:min-w-0" style="height: 5.5rem;">
                {{-- Escala de horas --}}
                @for($i = 0; $i <= ($endH - $startH); $i++)
                    @php $hPos = ($endH - $startH) > 0 ? ($i / ($endH - $startH)) * 100 : 0; @endphp
                    <div class="absolute top-0 border-l border-wfm-surface-border/40" style="left: {{ $hPos }}%; height: 0.75rem;"></div>
                    <span class="absolute text-[10px] text-wfm-surface-muted font-mono -ml-2" style="left: {{ $hPos }}%;">{{ sprintf('%02d:00', $startH + $i) }}</span>
                @endfor

                {{-- Fila 1 · Planificado --}}
                <div class="absolute left-0 right-0 rounded-sm bg-wfm-info/15 border border-wfm-info/30" style="top: 1.1rem; height: 1.1rem;" title="Turno planificado {{ $d['timeline_start'] }} - {{ $d['timeline_end'] }}"></div>
                @if(!empty($d['lunch_start']) && ($d['lunch_start'] ?? '--:--') !== '--:--')
                    @php try { $lm = \Carbon\Carbon::parse($d['lunch_start'])->hour * 60 + \Carbon\Carbon::parse($d['lunch_start'])->minute; $lmPct = max(0, min(100, (($lm - $startMin) / $spanMin) * 100)); } catch (\Throwable $th) { $lmPct = null; } @endphp
                    @if($lmPct !== null)
                        <div class="absolute w-1 rounded-sm bg-orange-400" style="left: {{ $lmPct }}%; top: 1.1rem; height: 1.1rem;" title="Almuerzo programado {{ $d['lunch_start'] }}"></div>
                    @endif
                @endif
                @if(!empty($d['break_start']) && ($d['break_start'] ?? '--:--') !== '--:--')
                    @php try { $bm = \Carbon\Carbon::parse($d['break_start'])->hour * 60 + \Carbon\Carbon::parse($d['break_start'])->minute; $bmPct = max(0, min(100, (($bm - $startMin) / $spanMin) * 100)); } catch (\Throwable $th) { $bmPct = null; } @endphp
                    @if($bmPct !== null)
                        <div class="absolute w-1 rounded-sm bg-yellow-400" style="left: {{ $bmPct }}%; top: 1.1rem; height: 1.1rem;" title="Descanso programado {{ $d['break_start'] }}"></div>
                    @endif
                @endif
                <span class="absolute text-[9px] font-semibold text-wfm-info" style="top: 1.15rem; left: 2px;">PLAN</span>

                {{-- Fila 2 · Registrado (segmentos por estado) --}}
                <div class="absolute left-0 right-0 rounded-sm bg-wfm-surface-muted/20" style="top: 2.6rem; height: 1.25rem;"></div>
                @forelse($segments as $t)
                    @php
                        $st = strtoupper(trim($t['agent_state'] ?? ''));
                        $color = $stateColorMap[$st] ?? 'bg-wfm-surface-muted/40';
                    @endphp
                    <div class="absolute h-full {{ $color }} rounded-sm group cursor-default" style="top: 2.6rem; height: 1.25rem; left: {{ $t['_left'] }}%; width: {{ $t['_width'] }}%;"
                         title="{{ $stateLabels[$st] ?? $st }} · {{ \Carbon\Carbon::parse($t['transition_time'])->timezone('America/Panama')->format('H:i') }} · {{ gmdate('H:i:s', $t['duration']) }}">
                        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block z-10">
                            <div class="bg-wfm-navy-900 text-white text-[10px] rounded px-2 py-1 whitespace-nowrap shadow-lg">
                                {{ $stateLabels[$st] ?? $st }}<br>
                                {{ \Carbon\Carbon::parse($t['transition_time'])->timezone('America/Panama')->format('H:i') }}
                                · {{ gmdate('H:i:s', $t['duration']) }}
                            </div>
                        </div>
                    </div>
                @empty
                    <span class="absolute text-[10px] text-wfm-surface-muted" style="top: 2.75rem; left: 2px;">Sin actividad registrada aún</span>
                @endforelse
                <span class="absolute text-[9px] font-semibold text-wfm-surface-muted" style="top: 2.65rem; left: 2px;">REAL</span>

                {{-- Fila 3 · Actividades intradía --}}
                @if($iaBlocks->isNotEmpty())
                    @foreach($iaBlocks as $ia)
                        <div class="absolute rounded-sm bg-violet-500/70 border border-violet-500" style="top: 4.15rem; height: 0.6rem; left: {{ $ia['_left'] }}%; width: {{ $ia['_width'] }}%;"
                             title="{{ $ia['name'] }} · {{ $ia['start'] }} - {{ $ia['end'] }}"></div>
                    @endforeach
                @endif

                {{-- Marcador Ahora --}}
                @if($nowPct !== null)
                    <div class="absolute top-0 w-0.5 bg-wfm-danger z-10" style="left: {{ $nowPct }}%; height: 4.9rem;">
                        <span class="absolute -top-0.5 left-1/2 -translate-x-1/2 text-[9px] text-wfm-danger font-bold whitespace-nowrap bg-white px-0.5">Ahora</span>
                    </div>
                @endif
            </div>
        </div>

        @if(count($legend) > 0)
            <div class="flex flex-wrap gap-x-3 gap-y-1 mt-1" aria-label="Leyenda de estados">
                @foreach($legend as $li)
                    <span class="inline-flex items-center gap-1 text-[10px] text-wfm-surface-muted">
                        <span class="w-2 h-2 rounded-sm {{ $li['color'] }}"></span>
                        {{ $li['label'] }}
                    </span>
                @endforeach
                @if($iaBlocks->isNotEmpty())
                    <span class="inline-flex items-center gap-1 text-[10px] text-wfm-surface-muted">
                        <span class="w-2 h-2 rounded-sm bg-violet-500"></span>
                        Actividad programada
                    </span>
                @endif
            </div>
        @endif
    </x-wfm.section>
@endif
</div>
