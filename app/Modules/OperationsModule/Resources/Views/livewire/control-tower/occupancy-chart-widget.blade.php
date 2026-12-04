<x-wfm.widget title="Occupancy por hora" description="Comparación hoy vs ayer" icon="chart-bar" wire:poll.120s>
    @if($hasData)
        @php
            $apexChartOptions = array_merge($chartOptions, [
                'yaxis' => ['min' => 0, 'max' => 100, 'labels' => ['formatter' => ['__callback' => 'percent']]],
                'tooltip' => ['y' => ['formatter' => ['__callback' => 'percent']]],
            ]);
        @endphp
        <x-apex-chart
            id="occupancy-chart"
            :options="$apexChartOptions"
            refresh-event="control-tower-refresh"
            height="220px"
            label="Gráfico de occupancy por hora"
        />
    @else
        <x-wfm.empty icon="chart-bar" message="Sin datos de ocupación" description="Las métricas por intervalo se generan cada 15 minutos." />
    @endif
</x-wfm.widget>
