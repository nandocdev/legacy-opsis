<x-wfm.widget title="SLA / ASA" description="Nivel de servicio y tiempo promedio de respuesta por hora" icon="presentation-chart-line" wire:poll.120s>
    @if (! $hasData)
        <x-wfm.empty icon="presentation-chart-line" message="Sin datos SLA/ASA" description="No hay llamadas registradas para la fecha seleccionada." />
    @else
        @php
            $apexChartOptions = array_merge($chartOptions, [
                'yaxis' => [
                    ['min' => 0, 'max' => 100, 'labels' => ['formatter' => ['__callback' => 'percent']], 'title' => ['text' => 'SLA', 'style' => ['fontSize' => '10px']]],
                    ['opposite' => true, 'labels' => ['formatter' => ['__callback' => 'seconds']], 'title' => ['text' => 'ASA', 'style' => ['fontSize' => '10px']]],
                ],
                'tooltip' => [
                    'shared' => true,
                    'y' => [
                        ['formatter' => ['__callback' => 'percent']],
                        ['formatter' => ['__callback' => 'seconds']],
                        ['formatter' => ['__callback' => 'percent']],
                        ['formatter' => ['__callback' => 'seconds']],
                    ],
                ],
            ]);
        @endphp
        <x-apex-chart
            id="sla-asa-chart"
            :options="$apexChartOptions"
            refresh-event="control-tower-refresh"
            height="220px"
            label="Gráfico de SLA y ASA por hora"
        />
    @endif
</x-wfm.widget>
