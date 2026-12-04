<x-wfm.widget title="Comparativo de volumen" description="Llamadas atendidas y abandonadas: semana actual vs anterior" icon="chart-bar-square">
    <div class="flex flex-wrap items-center gap-3 mb-3 type-body-dense text-slate-500">
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600" aria-hidden="true"></span>Atendidas actual</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-600" aria-hidden="true"></span>Abandonadas actual</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-200" aria-hidden="true"></span>Atendidas anterior</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-200" aria-hidden="true"></span>Abandonadas anterior</span>
    </div>

    @php
        $apexChartOptions = [
            'chart' => ['type' => 'bar', 'height' => 320, 'stacked' => true, 'toolbar' => ['show' => false], 'fontFamily' => 'inherit'],
            'series' => [
                ['name' => 'Atendidas ('.$volumeComparison['prev_week_label'].')', 'group' => 'anterior', 'data' => $volumeComparison['previous_handled']],
                ['name' => 'Abandonadas ('.$volumeComparison['prev_week_label'].')', 'group' => 'anterior', 'data' => $volumeComparison['previous_abandoned']],
                ['name' => 'Atendidas ('.$volumeComparison['curr_week_label'].')', 'group' => 'actual', 'data' => $volumeComparison['current_handled']],
                ['name' => 'Abandonadas ('.$volumeComparison['curr_week_label'].')', 'group' => 'actual', 'data' => $volumeComparison['current_abandoned']],
            ],
            'xaxis' => ['categories' => $volumeComparison['labels'], 'labels' => ['style' => ['fontSize' => '11px']]],
            'colors' => ['#86efac', '#fca5a5', '#16a34a', '#dc2626'],
            'plotOptions' => ['bar' => ['horizontal' => false, 'columnWidth' => '60%', 'borderRadius' => 3]],
            'dataLabels' => ['enabled' => false],
            'legend' => ['show' => false],
            'grid' => ['borderColor' => '#e2e8f0', 'strokeDashArray' => 2],
            'tooltip' => ['shared' => true, 'intersect' => false],
        ];
    @endphp

    <x-apex-chart id="volume-comparison-chart" :options="$apexChartOptions" height="320px" label="Comparativo de volumen semanal" />
</x-wfm.widget>
