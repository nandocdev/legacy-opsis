<div class="contents">
@php
    $queueData = collect($d['calls_by_queue'] ?? []);
    $scatterData = $d['call_scatter_data'] ?? [];
    $hasAnyData = $queueData->isNotEmpty() || ! empty($scatterData);
    $qTotalHandled = $queueData->sum(fn($q) => (int) ($q->handled ?? $q->total_offered ?? 0));
@endphp
@if($hasAnyData)
    <x-wfm.section title="Desempeño por cola" :description="$qTotalHandled . ' interacciones atendidas en ' . $queueData->count() . ($queueData->count() === 1 ? ' cola' : ' colas')" class="h-full">
        <div class="overflow-x-auto touch-scroll">
            <x-wfm.table :headers="['Cola', 'Atendidas', 'AHT', 'T. hablado acum.', 'Máx', 'Mín', 'Media', 'Desv. est.']" compact>
                @php $qTotalCalls = 0; $qTotalTalk = 0; $qCount = 0; @endphp
                @foreach($queueData as $q)
                    @php
                        $qc = (int) ($q->handled ?? $q->total_offered ?? 0);
                        $qaht = $q->avg_aht ? (float) $q->avg_aht : 0;
                        $qTalk = (int) ($q->total_talk ?? 0);
                        $qMax = (int) ($q->max_talk ?? 0);
                        $qMin = (int) ($q->min_talk ?? 0);
                        $qMean = (float) ($q->mean_talk ?? 0);
                        $qStd = (float) ($q->std_talk ?? 0);
                        $qTotalCalls += $qc;
                        $qTotalTalk += $qTalk;
                        $qCount++;
                    @endphp
                    <flux:table.row>
                        <flux:table.cell class="font-medium text-xs">{{ $q->queue_name ?? '—' }}</flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qc }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qaht > 0 ? number_format($qaht, 1) . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qTalk > 0 ? gmdate('H:i:s', $qTalk) : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qMax > 0 ? $qMax . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qMin > 0 ? $qMin . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs text-wfm-info tabular-nums">{{ $qMean > 0 ? number_format($qMean, 1) . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs text-wfm-warning tabular-nums">{{ $qStd > 0 ? '±' . number_format($qStd, 1) . 's' : '—' }}</span></flux:table.cell>
                    </flux:table.row>
                @endforeach
                @if($qCount > 1)
                    @php
                        $sStats = $d['call_scatter_stats'] ?? ['max' => 0, 'min' => 0, 'mean' => 0, 'std' => 0];
                    @endphp
                    <flux:table.row class="font-bold">
                        <flux:table.cell class="text-xs">Total</flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qTotalCalls }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qTotalCalls > 0 ? number_format($qTotalTalk / $qTotalCalls, 1) . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $qTotalTalk > 0 ? gmdate('H:i:s', $qTotalTalk) : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $sStats['max'] > 0 ? $sStats['max'] . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs tabular-nums">{{ $sStats['min'] > 0 ? $sStats['min'] . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs text-wfm-info tabular-nums">{{ $sStats['mean'] > 0 ? number_format($sStats['mean'], 1) . 's' : '—' }}</span></flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs text-wfm-warning tabular-nums">{{ $sStats['std'] > 0 ? '±' . number_format($sStats['std'], 1) . 's' : '—' }}</span></flux:table.cell>
                    </flux:table.row>
                @endif
            </x-wfm.table>
        </div>

        @if(!empty($scatterData))
            <div class="mt-3 border-t border-wfm-surface-border pt-3">
                <div class="mb-1 flex items-center justify-between">
                    <p class="text-xs font-semibold text-wfm-navy-800 dark:text-white">Distribución de atenciones por cola</p>
                    @php $sStats = $d['call_scatter_stats'] ?? ['max' => 0, 'min' => 0, 'mean' => 0, 'std' => 0]; @endphp
                    <div class="flex items-center gap-3 text-[10px] text-wfm-surface-muted bg-wfm-surface px-2 py-1 rounded border border-wfm-surface-border/50 tabular-nums">
                        <span>Máx <strong class="text-wfm-navy-800 dark:text-white">{{ number_format($sStats['max']) }}s</strong></span>
                        <span>Media <strong class="text-wfm-info">{{ number_format($sStats['mean'], 1) }}s</strong></span>
                        <span>Desv. <strong class="text-wfm-warning">±{{ number_format($sStats['std'], 1) }}s</strong></span>
                    </div>
                </div>
                @php
                    $scatterColors = ['#3b82f6','#ef4444','#10b981','#f59e0b','#8b5cf6','#ec4899','#06b6d4','#f97316','#6366f1','#14b8a6','#e11d48','#84cc16','#d946ef','#0ea5e9','#fb923c','#22d3ee','#a855f7','#34d399','#f472b6'];
                    $series = $d['call_scatter_data'] ?? [];
                    $seriesWithColors = array_map(fn ($s, $i) => array_merge($s, ['color' => $scatterColors[$i % count($scatterColors)]]), $series, array_keys($series));

                    $schedEntry = $d['scheduled_entry'] ?? '06:00';
                    $shiftStartParts = explode(':', $schedEntry);
                    $shiftStartTotal = ((int) ($shiftStartParts[0] ?? 6)) * 60 + ((int) ($shiftStartParts[1] ?? 0));

                    $lunchMin = ($d['lunch_start'] ?? null) && $schedEntry !== '--:--'
                        ? (int) \Carbon\Carbon::parse($d['lunch_start'])->diffInMinutes(\Carbon\Carbon::parse($schedEntry), false)
                        : null;

                    $chartOptions = json_encode([
                        'chart' => [
                            'type' => 'scatter',
                            'toolbar' => ['show' => false],
                            'zoom' => ['enabled' => false],
                            'animations' => ['enabled' => false],
                            'offsetX' => 0,
                            'offsetY' => 0,
                            'parentHeightOffset' => 0,
                        ],
                        'colors' => $scatterColors,
                        'series' => $seriesWithColors,
                        'xaxis' => [
                            'title' => ['text' => 'Hora del día', 'style' => ['fontSize' => '11px']],
                            'min' => $d['call_scatter_x_min'] ?? -60,
                            'max' => $d['call_scatter_x_max'] ?? 540,
                            'tickAmount' => 10,
                            'labels' => ['formatter' => ['__callback' => 'timeOfDay', 'params' => ['shiftStart' => $shiftStartTotal]]],
                        ],
                        'yaxis' => [
                            'title' => ['text' => 'Talk Time (segundos)', 'style' => ['fontSize' => '11px']],
                            'labels' => ['formatter' => ['__callback' => 'seconds']],
                        ],
                        'markers' => [
                            'size' => 6,
                            'strokeWidth' => 1,
                            'strokeOpacity' => 0.6,
                        ],
                        'tooltip' => [
                            'custom' => ['__callback' => 'scatterTooltip', 'params' => ['shiftStart' => $shiftStartTotal]],
                        ],
                        'grid' => [
                            'show' => true,
                            'borderColor' => '#e5e7eb',
                            'strokeDashArray' => 2,
                            'padding' => ['left' => 20, 'right' => 10, 'top' => 10, 'bottom' => 10],
                        ],
                        'annotations' => $lunchMin !== null ? [
                            'xaxis' => [[
                                'x' => $lunchMin,
                                'borderColor' => '#f59e0b',
                                'strokeDashArray' => 4,
                                'label' => [
                                    'borderColor' => '#f59e0b',
                                    'position' => 'top',
                                    'style' => ['color' => '#fff', 'background' => '#f59e0b', 'fontSize' => '9px'],
                                    'text' => 'Almuerzo',
                                ],
                            ]],
                        ] : new \stdClass(),
                    ]);
                @endphp
                <x-apex-chart id="aht-scatter" :options="$chartOptions" height="280" />
            </div>
        @endif
    </x-wfm.section>
@else
    <x-wfm.section title="Desempeño por cola" description="Interacciones atendidas por cola asignada" class="h-full flex flex-col [&>div:last-child]:flex-1 [&>div:last-child]:flex [&>div:last-child]:flex-col">
        <div class="grid flex-1 place-items-center">
            <x-wfm.empty icon="phone" message="Sin métricas por cola para este día." />
        </div>
    </x-wfm.section>
@endif
</div>
