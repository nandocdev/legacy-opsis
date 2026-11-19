@php
    $schedLabel = ($d['scheduled_entry'] ?? '--:--') . ' – ' . ($d['scheduled_end'] ?? '--:--');
    $schedSecs = 0;
    try {
        if (($d['scheduled_entry'] ?? '--:--') !== '--:--' && ($d['scheduled_end'] ?? '--:--') !== '--:--') {
            $schedSecs = \Carbon\Carbon::parse($d['scheduled_entry'])->diffInSeconds(\Carbon\Carbon::parse($d['scheduled_end']));
            if ($schedSecs < 0) { $schedSecs += 24 * 3600; }
        }
    } catch (\Throwable $th) {}
    $connSecs = $d['total_seconds'] ?? 0;
    $readySecs = $d['ready'] ?? 0;
    $attSecs = ($d['talk'] ?? 0) + ($d['acw'] ?? 0);
    $readyPct = $connSecs > 0 ? round(($readySecs / $connSecs) * 100, 1) : 0;

    $adhRaw = $d['adherence'] ?? null;
    $adhVal = is_numeric($adhRaw) ? (float) $adhRaw : null;

    $remaining = '—';
    if ($isHistorical) {
        $remaining = '—';
    } elseif (($d['scheduled_end'] ?? '--:--') !== '--:--') {
        try {
            $endToday = \Carbon\Carbon::parse($selDate ?? $selectedDate ?? now()->toDateString())->setTimeFromTimeString($d['scheduled_end']);
            $diffSecs = $endToday->diffInSeconds(now(), false);
            $remaining = $diffSecs > 0 ? gmdate('H:i', $diffSecs) : 'Completada';
        } catch (\Throwable $th) { $remaining = '—'; }
    }
@endphp
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
    @if(!$isHistorical)
        <x-wfm.kpi :value="$schedSecs > 0 ? gmdate('H:i', $schedSecs) : '—'" label="Horas programadas" :comparison="'Turno ' . $schedLabel" icon="calendar" />
        <x-wfm.kpi :value="gmdate('H:i:s', $connSecs)" label="Tiempo conectado" :comparison="$schedSecs > 0 ? 'de ' . gmdate('H:i', $schedSecs) . ' programadas' : 'Sin turno programado'" icon="clock" color="info" />
        <x-wfm.kpi :value="gmdate('H:i:s', $readySecs)" label="Tiempo disponible" :comparison="$readyPct . '% del tiempo conectado'" icon="check-badge" color="success" />
        <x-wfm.kpi :value="gmdate('H:i:s', $attSecs)" label="Tiempo en atención" comparison="Habla + trabajo posterior" icon="phone" color="info" />
        @if($adhVal !== null)
            <x-wfm.kpi :value="$adhVal . '%'" label="Adherencia actual" :trend="$adhVal . '% del horario'" trend-direction="{{ $adhVal >= 80 ? 'up' : 'down' }}" icon="chart-pie" :color="$adhVal >= 80 ? 'success' : ($adhVal >= 60 ? 'warning' : 'danger')" />
        @else
            <x-wfm.kpi :value="'—'" label="Adherencia actual" comparison="Aún no calculable hoy" icon="chart-pie" />
        @endif
        <x-wfm.kpi :value="$remaining" label="Tiempo restante" :comparison="'Fin ' . ($d['scheduled_end'] ?? '--:--')" icon="clock" />
    @else
        <x-wfm.kpi :value="($d['productivity_pct'] ?? 0) . '%'" label="Productividad" icon="chart-pie" color="info" />
        <x-wfm.kpi :value="$d['handled_calls'] ?? 0" label="Llamadas Atendidas" icon="phone" color="success" />
        <x-wfm.kpi :value="($d['avg_handle_time'] ?? 0) . 's'" label="AHT Promedio" icon="clock" />
        <x-wfm.kpi :value="gmdate('H:i:s', $d['aux_seconds'] ?? 0)" label="Tiempo Auxiliar" icon="clock" color="warning" />
    @endif
</div>
