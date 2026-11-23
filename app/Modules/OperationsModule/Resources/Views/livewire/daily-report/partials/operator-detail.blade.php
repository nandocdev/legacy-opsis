@php
    $hasTelemetry = (bool) ($row['has_telemetry'] ?? false);
    $duration = fn (int $seconds): string => $hasTelemetry ? gmdate('H:i:s', $seconds) : '—';
@endphp

<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <p class="type-headline-md text-slate-900">Detalle de {{ $row['full_name'] }}</p>
            @if($row['has_schedule'])
                <span class="badge-wfm-info">Programado {{ $row['scheduled_entry'] }}@if($row['scheduled_end'])–{{ $row['scheduled_end'] }}@endif</span>
            @else
                <span class="badge-wfm-desconectado">Sin horario asignado</span>
            @endif
            @if($row['is_late'])
                <span class="badge-wfm-pausa"><span aria-hidden="true">▲</span>Tardanza {{ $row['late_minutes'] > 0 ? '+'.$row['late_minutes'].' min' : '< 1 min' }}</span>
            @endif
            @if($row['adherence_pct'] !== null)
                <span class="badge-wfm-info" title="Adherencia según reporte consolidado">
                    <span aria-hidden="true">●</span>Adherencia {{ number_format((float) $row['adherence_pct'], 1) }}%
                </span>
            @else
                <span class="badge-wfm-desconectado"><span aria-hidden="true">?</span>Adherencia sin evaluar</span>
            @endif
        </div>

        @if($canViewOperatorDetail || $view === 'operator')
            <a href="{{ route('operations.agent-performance', $row['employee_id']) }}" class="btn-wfm-secondary">
                <flux:icon.chart-bar class="h-3.5 w-3.5" />
                Ver desempeño
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-2 lg:grid-cols-3">
        <div class="rounded border border-wfm-hairline bg-white p-2.5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="type-label-caps text-slate-500">Tiempos de la jornada</h3>
                @if(! $hasTelemetry)
                    <span class="badge-wfm-desconectado"><span aria-hidden="true">?</span>Sin telemetría</span>
                @endif
            </div>
            <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Conectado</dt>
                    <dd class="type-data text-slate-900">{{ $duration((int) $row['logged_in_seconds']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Talk</dt>
                    <dd class="type-data text-slate-900">{{ $duration((int) $row['talk_seconds']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Ready</dt>
                    <dd class="type-data text-slate-900">{{ $duration((int) $row['ready_seconds']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">No disponible</dt>
                    <dd class="type-data text-slate-900">{{ $duration((int) $row['not_ready_seconds']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">ACW / Work</dt>
                    <dd class="type-data text-slate-900">{{ $duration((int) $row['work_seconds']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Almuerzo real</dt>
                    <dd class="type-data text-slate-900">{{ $row['realtime_lunch_seconds'] > 0 ? gmdate('H:i:s', (int) $row['realtime_lunch_seconds']) : '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Descanso real</dt>
                    <dd class="type-data text-slate-900">{{ $row['realtime_break_seconds'] > 0 ? gmdate('H:i:s', (int) $row['realtime_break_seconds']) : '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Entrada real</dt>
                    <dd class="type-data text-slate-900">{{ $row['realtime_entry'] ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded border border-wfm-hairline bg-white p-2.5">
            <h3 class="type-label-caps text-slate-500">Llamadas y colas</h3>
            <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Ofrecidas</dt>
                    <dd class="type-data text-slate-900">{{ number_format($row['calls_offered']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Atendidas</dt>
                    <dd class="type-data text-slate-900">{{ number_format($row['calls_handled']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">Abandonadas</dt>
                    <dd class="type-data text-slate-900">{{ number_format($row['calls_abandoned']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="type-body-dense text-slate-500">AHT</dt>
                    <dd class="type-data text-slate-900"><x-wfm.aht :seconds="$row['aht_seconds']" /></dd>
                </div>
            </dl>

            @if(count($row['queue_performance']) > 0)
                <div class="mt-2 divide-y divide-wfm-hairline border-t border-wfm-hairline pt-1.5">
                    @foreach($row['queue_performance'] as $queue)
                        <div class="flex items-center justify-between gap-2 py-1">
                            <span class="type-body-dense min-w-0 truncate text-slate-700">{{ $queue['queue_name'] }}</span>
                            <span class="type-data shrink-0 text-slate-800">{{ $queue['handled'] }} / {{ $queue['total_offered'] }}</span>
                            <span class="type-body-dense shrink-0 text-slate-500">
                                <x-wfm.aht :seconds="$queue['avg_aht']" />
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="type-body-dense mt-2 text-slate-400">Sin llamadas por cola asociadas.</p>
            @endif
        </div>

        <div class="space-y-2">
            <div class="rounded border border-wfm-hairline bg-white p-2.5">
                <h3 class="type-label-caps text-slate-500">Actividades intradía</h3>
                @if(count($row['intraday_events']) > 0)
                    <ul class="mt-1.5 space-y-1">
                        @foreach($row['intraday_events'] as $event)
                            <li class="flex items-start justify-between gap-2">
                                <span class="min-w-0">
                                    <span class="type-body-dense block truncate text-slate-800">{{ $event['title'] }}</span>
                                    <span class="type-body-dense block truncate text-slate-400">{{ $event['detail'] }}</span>
                                </span>
                                <span class="type-data shrink-0 text-slate-600">{{ $event['time'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="type-body-dense mt-1.5 text-slate-400">Sin actividades registradas.</p>
                @endif
            </div>

            <div class="rounded border border-wfm-hairline bg-white p-2.5">
                <h3 class="type-label-caps text-slate-500">Excepciones de horario</h3>
                @if(count($row['exceptions']) > 0)
                    <ul class="mt-1.5 space-y-1">
                        @foreach($row['exceptions'] as $exception)
                            <li class="flex items-start justify-between gap-2">
                                <span class="type-body-dense min-w-0 truncate text-slate-700">{{ $exception['reason'] }}</span>
                                <span class="type-body-dense shrink-0 text-slate-500">
                                    {{ $exception['is_full_day'] ? 'Jornada completa' : ($exception['start'] ?? '--:--').'–'.($exception['end'] ?? '--:--') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="type-body-dense mt-1.5 text-slate-400">Sin excepciones registradas.</p>
                @endif
            </div>
        </div>
    </div>
</div>
