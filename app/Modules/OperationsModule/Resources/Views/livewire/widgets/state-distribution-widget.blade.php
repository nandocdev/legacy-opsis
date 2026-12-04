<x-wfm.widget title="Distribución de estados" :description="$this->isHistorical ? 'Distribución histórica' : 'Distribución en tiempo real'" icon="chart-pie">
    @php
        $apexChartOptions = [
            'chart' => ['type' => 'donut', 'height' => 260, 'animations' => ['enabled' => true, 'easing' => 'easeinout', 'speed' => 500]],
            'series' => array_values($stateDistribution),
            'labels' => array_keys($stateDistribution),
            'colors' => ['#10b981', '#0284c7', '#f59e0b', '#64748b'],
            'dataLabels' => ['enabled' => false],
            'legend' => ['show' => false],
            'stroke' => ['width' => 2, 'colors' => ['#ffffff']],
            'plotOptions' => ['pie' => ['donut' => ['size' => '72%', 'labels' => ['show' => true, 'name' => ['show' => true, 'offsetY' => -10, 'fontSize' => '12px', 'color' => '#64748b'], 'value' => ['show' => true, 'offsetY' => 4, 'fontSize' => '20px', 'fontWeight' => '700', 'color' => '#0b1c30'], 'total' => ['show' => true, 'label' => 'Agentes', 'color' => '#64748b', 'formatter' => ['__callback' => 'agentTotal']]]]]],
            'tooltip' => ['enabled' => true, 'theme' => 'light'],
        ];
        $legendColors = ['Ready' => 'bg-emerald-500', 'Talking' => 'bg-sky-600', 'AUX' => 'bg-amber-500', 'Offline' => 'bg-slate-400'];
    @endphp

    <x-apex-chart id="state-distribution-chart" :options="$apexChartOptions" height="260px" label="Distribución de estados de agentes" />

    <div class="mt-3 space-y-1.5">
        @foreach($stateDistribution as $label => $count)
            <div class="flex justify-between items-center type-body-dense">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-sm {{ $legendColors[$label] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                    <span class="text-slate-600">{{ $label }}</span>
                </div>
                <span class="font-semibold tabular-nums text-slate-900">{{ $count }}</span>
            </div>
        @endforeach
    </div>

    <x-slot:footer>
        <p class="type-body-dense text-slate-500">Incluye agentes en cargos de Operador I, II y coordinadores.</p>
    </x-slot:footer>
</x-wfm.widget>
