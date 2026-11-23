@php
    $hourly = $summary->hourlyCalls;
    $stateLabels = array_column($summary->stateDistribution, 'label');
    $stateMinutes = array_column($summary->stateDistribution, 'minutes');
    $stateTotal = array_sum($stateMinutes);
    $chartKey = $date.'|'.$view.'|'.md5(json_encode([$hourly, $summary->stateDistribution]));

    $hourlyOptions = [
        'chart' => [
            'type' => 'bar',
            'height' => 280,
            'toolbar' => ['show' => false],
            'fontFamily' => 'Work Sans, sans-serif',
            'foreColor' => '#64748b',
            'animations' => ['enabled' => false],
        ],
        'series' => [
            ['name' => 'Ofrecidas', 'data' => $hourly['offered']],
            ['name' => 'Atendidas', 'data' => $hourly['handled']],
        ],
        'xaxis' => [
            'categories' => $hourly['categories'],
            'axisBorder' => ['color' => '#e2e8f0'],
            'axisTicks' => ['color' => '#e2e8f0'],
            'labels' => ['style' => ['fontSize' => '11px']],
        ],
        'yaxis' => [
            'labels' => ['style' => ['fontSize' => '11px']],
        ],
        'colors' => ['#93ccff', '#006398'],
        'plotOptions' => [
            'bar' => [
                'columnWidth' => '55%',
                'borderRadius' => 2,
                'borderRadiusApplication' => 'end',
            ],
        ],
        'dataLabels' => ['enabled' => false],
        'grid' => [
            'borderColor' => '#e2e8f0',
            'strokeDashArray' => 3,
            'padding' => ['left' => 4, 'right' => 4],
        ],
        'legend' => [
            'position' => 'top',
            'horizontalAlign' => 'right',
            'fontSize' => '11px',
            'markers' => ['size' => 5],
        ],
        'tooltip' => ['y' => ['formatter' => ['__callback' => 'integer']]],
        'states' => ['hover' => ['filter' => ['type' => 'none']]],
    ];

    $stateColors = [
        'Productivo' => '#006398',
        'Disponible' => '#10b981',
        'Auxiliar' => '#f59e0b',
        'Desconectado' => '#64748b',
        'Otro' => '#cbd5e1',
    ];
    $statePalette = array_map(fn (string $label): string => $stateColors[$label] ?? '#94a3b8', $stateLabels);

    $stateOptions = [
        'chart' => [
            'type' => 'donut',
            'height' => 280,
            'fontFamily' => 'Work Sans, sans-serif',
            'foreColor' => '#64748b',
            'animations' => ['enabled' => false],
        ],
        'labels' => $stateLabels,
        'series' => $stateMinutes,
        'colors' => $statePalette,
        'dataLabels' => ['enabled' => false],
        'legend' => ['show' => false],
        'stroke' => ['width' => 0],
        'tooltip' => ['y' => ['formatter' => ['__callback' => 'integer']]],
        'plotOptions' => [
            'pie' => [
                'expandOnClick' => false,
                'donut' => [
                    'size' => '64%',
                    'labels' => [
                        'show' => true,
                        'name' => ['show' => true, 'fontSize' => '11px', 'color' => '#64748b'],
                        'value' => ['show' => true, 'fontSize' => '20px', 'fontWeight' => 700, 'color' => '#0f172a'],
                        'total' => [
                            'show' => true,
                            'label' => 'min',
                            'fontSize' => '11px',
                            'color' => '#64748b',
                            'formatter' => ['__callback' => 'integer'],
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp

<div class="grid grid-cols-1 gap-3 xl:grid-cols-3" data-tour="daily-report-analysis">
    <x-wfm.dashboard-card class="xl:col-span-2" title="Volumen por hora"
        description="Llamadas ofrecidas y atendidas según la hora de inicio del contacto.">
        @if($hourly['has_data'])
            <div wire:key="hourly-chart-{{ $chartKey }}">
                <x-apex-chart id="daily-hourly-chart" :options="$hourlyOptions" height="280px"
                    label="Volumen de llamadas ofrecidas y atendidas por hora" />
            </div>
            <table class="sr-only">
                <caption>Volumen de llamadas por hora</caption>
                <thead>
                    <tr>
                        <th scope="col">Hora</th>
                        <th scope="col">Ofrecidas</th>
                        <th scope="col">Atendidas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($hourly['categories'] as $index => $category)
                        <tr>
                            <th scope="row">{{ $category }}</th>
                            <td>{{ $hourly['offered'][$index] ?? 0 }}</td>
                            <td>{{ $hourly['handled'][$index] ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-wfm-hairline pt-2">
                <p class="type-body-dense text-slate-500">
                    Hora pico:
                    <span class="type-data text-slate-800">{{ $hourly['peak_label'] }}</span>
                    con <span class="type-data text-slate-800">{{ number_format($hourly['peak_value']) }}</span> ofrecidas
                </p>
                <p class="type-body-dense text-slate-400">Serie azul clara: ofrecidas · azul fuerte: atendidas</p>
            </div>
        @else
            <x-wfm.empty icon="chart-bar" message="Sin volumen de llamadas por hora"
                description="No hay contactos registrados para el alcance seleccionado." />
        @endif
    </x-wfm.dashboard-card>

    <x-wfm.dashboard-card title="Distribución de estados"
        description="Tiempo acumulado por categoría operativa en el alcance consultado.">
        @if($stateTotal > 0)
            <div wire:key="state-chart-{{ $chartKey }}">
                <x-apex-chart id="daily-state-chart" :options="$stateOptions" height="250px"
                    label="Distribución del tiempo por estado operativo" />
            </div>
            <ul class="mt-1 space-y-1.5" aria-label="Detalle de distribución de estados">
                @foreach($summary->stateDistribution as $state)
                    <li class="flex items-center justify-between gap-2">
                        <span class="flex min-w-0 items-center gap-1.5">
                            <span class="h-2 w-2 shrink-0 rounded-sm" style="background-color: {{ $stateColors[$state['label']] ?? '#94a3b8' }}" aria-hidden="true"></span>
                            <span class="type-body-dense truncate text-slate-600">{{ $state['label'] }}</span>
                        </span>
                        <span class="type-data text-slate-800">{{ number_format($state['minutes']) }} min</span>
                    </li>
                @endforeach
            </ul>
        @else
            <x-wfm.empty icon="chart-pie" message="Sin tiempos de estado registrados"
                description="La telemetría de estados no reporta duraciones para esta fecha." />
        @endif
    </x-wfm.dashboard-card>
</div>

<div class="grid grid-cols-1 gap-3 xl:grid-cols-5">
    <x-wfm.dashboard-card class="xl:col-span-3" title="Comparación por equipo"
        description="Consolidado de los operadores visibles; útil para detectar desviaciones por equipo.">
        @if(count($summary->teamRows) > 0)
            <div class="touch-scroll overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr>
                            <th scope="col" class="table-wfm-head-cell text-left">Equipo</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Operadores</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Conectado</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Atendidas</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Ocupación</th>
                            <th scope="col" class="table-wfm-head-cell text-right">AHT</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Incidencias</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wfm-hairline">
                        @foreach($summary->teamRows as $team)
                            <tr class="table-wfm-row-hover">
                                <td class="table-wfm-cell font-medium text-slate-800">{{ $team['team_name'] }}</td>
                                <td class="table-wfm-cell-numeric">
                                    {{ $team['connected'] }}<span class="text-slate-400"> / {{ $team['scheduled'] }}</span>
                                </td>
                                <td class="table-wfm-cell-numeric">
                                    @php
                                        $teamHours = intdiv((int) $team['connected_seconds'], 3600);
                                        $teamMinutes = intdiv((int) $team['connected_seconds'] % 3600, 60);
                                    @endphp
                                    {{ $teamHours }}h {{ $teamMinutes }}m
                                </td>
                                <td class="table-wfm-cell-numeric">{{ number_format($team['calls_handled']) }}</td>
                                <td class="table-wfm-cell-numeric">
                                    @if($team['connected_seconds'] > 0)
                                        <div class="flex items-center justify-end gap-1.5">
                                            <div class="h-1 w-8 overflow-hidden rounded bg-wfm-soft" aria-hidden="true">
                                                <div class="h-full rounded bg-wfm-operational" style="width: {{ min(100, $team['occupancy_pct']) }}%"></div>
                                            </div>
                                            <span>{{ number_format($team['occupancy_pct'], 1) }}%</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="table-wfm-cell-numeric"><x-wfm.aht :seconds="$team['aht_seconds']" /></td>
                                <td class="table-wfm-cell-numeric">
                                    @if($team['incidents'] > 0)
                                        <span class="badge-wfm-pausa"><span aria-hidden="true">▲</span>{{ $team['incidents'] }}</span>
                                    @else
                                        <span class="type-body-dense text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-wfm.empty icon="users" message="Sin equipos en el alcance" description="Ajusta los filtros o consulta otra fecha." />
        @endif
    </x-wfm.dashboard-card>

    <x-wfm.dashboard-card class="xl:col-span-2" title="Carga por cola"
        description="Volumen agregado de los operadores visibles y cumplimiento de la meta de AHT.">
        @if(count($summary->queueRows) > 0)
            <div class="space-y-2.5">
                @foreach($summary->queueRows as $queue)
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="type-body-dense truncate font-semibold text-slate-800">{{ $queue['queue_name'] }}</p>
                            <p class="type-data shrink-0 text-slate-600">{{ number_format($queue['handled']) }} / {{ number_format($queue['offered']) }}</p>
                        </div>
                        <div class="mt-1 flex items-center gap-2">
                            <div class="h-1.5 flex-1 overflow-hidden rounded bg-wfm-soft" aria-hidden="true">
                                <div class="h-full rounded bg-wfm-operational" style="width: {{ $queue['handled_ratio_pct'] }}%"></div>
                            </div>
                            <span class="type-body-dense text-slate-500">AHT <x-wfm.aht :seconds="$queue['avg_aht']" /></span>
                            @if($queue['meets_goal'] === true)
                                <span class="badge-wfm-adherente"><span aria-hidden="true">●</span>Meta</span>
                            @elseif($queue['meets_goal'] === false)
                                <span class="badge-wfm-pausa"><span aria-hidden="true">▲</span>Sobre meta</span>
                            @endif
                        </div>
                        <p class="type-body-dense mt-0.5 text-slate-400">
                            {{ number_format($queue['abandoned']) }} abandonadas
                            @if($queue['aht_goal'] !== null)
                                · meta <x-wfm.aht :seconds="$queue['aht_goal']" />
                            @endif
                        </p>
                    </div>
                @endforeach
            </div>
        @else
            <x-wfm.empty icon="phone" message="Sin actividad de colas" description="No hay contactos atribuidos a los operadores visibles." />
        @endif
    </x-wfm.dashboard-card>
</div>
