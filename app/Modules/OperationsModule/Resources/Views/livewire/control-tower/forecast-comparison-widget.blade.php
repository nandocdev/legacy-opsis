<x-wfm.widget title="Forecast vs real" description="Volumen previsto frente a volumen real por hora" icon="chart-bar-square" wire:poll.300s>
    @if ($hasForecast)
        @php
            $apexChartOptions = array_merge($chartOptions, [
                'yaxis' => ['labels' => ['formatter' => ['__callback' => 'integer']]],
                'tooltip' => ['shared' => true, 'y' => ['formatter' => ['__callback' => 'calls']]],
            ]);
        @endphp
        <x-apex-chart
            id="forecast-comparison-chart"
            :options="$apexChartOptions"
            height="220px"
            label="Gráfico de forecast vs volumen real"
        />
    @else
        <x-wfm.empty icon="chart-bar-square" message="Sin forecast publicado" description="No hay un forecast publicado para la fecha seleccionada." />
    @endif
</x-wfm.widget>
