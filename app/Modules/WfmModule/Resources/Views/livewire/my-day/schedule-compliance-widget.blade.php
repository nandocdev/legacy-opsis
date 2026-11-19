<x-wfm.section title="Adherencia al horario" :description="$d['has_exceptions'] ?? false ? 'Día con excepción de horario' : 'Programado frente a registrado'" class="h-full">
    @php
        $adhRaw = $d['adherence'] ?? null;
        $adhVal = is_numeric($adhRaw) ? (float) $adhRaw : null;
        $noSchedule = ($d['scheduled_entry'] ?? '--:--') === '--:--';
        $entryDiff = $d['entry_diff'] ?? null;
        $entryLabel = $entryDiff !== null ? ($entryDiff <= 0 ? (string) $entryDiff : '+' . $entryDiff) . ' min' : '—';
        $lunchDiff = $d['lunch_diff'] ?? null;
        $lunchLabel = $lunchDiff !== null ? ($lunchDiff <= 0 ? (string) $lunchDiff : '+' . $lunchDiff) . ' min' : '—';
        $breakDiff = $d['break_diff'] ?? null;
        $breakLabel = $breakDiff !== null ? ($breakDiff <= 0 ? (string) $breakDiff : '+' . $breakDiff) . ' min' : '—';
        $endDiff = $d['end_diff'] ?? null;
        $endLabel = $endDiff !== null ? ($endDiff <= 0 ? (string) $endDiff : '+' . $endDiff) . ' min' : '—';
        $totalAcum = ($d['total_seconds'] ?? 0) > 0 ? gmdate('H:i', $d['total_seconds']) : '—';
        $productiveAcum = ($d['productive_seconds'] ?? 0) > 0 ? gmdate('H:i', $d['productive_seconds']) : '—';
        $lunchAcum = ($d['lunch'] ?? 0) > 0 ? gmdate('H:i', $d['lunch']) : '—';
        $breakAcum = ($d['break'] ?? 0) > 0 ? gmdate('H:i', $d['break']) : '—';
        $compliance = [
            ['label' => 'Entrada', 'sched' => $d['scheduled_entry'] ?? '--:--', 'real' => $d['real_entry'] ?? '--:--', 'acum' => $productiveAcum, 'diff' => $entryLabel, 'ok' => ($entryDiff !== null && $entryDiff <= 5)],
            ['label' => 'Almuerzo', 'sched' => $d['lunch_start'] ?? '--:--', 'real' => $d['first_lunch_time'] ?? '—', 'acum' => $lunchAcum, 'diff' => $lunchLabel, 'ok' => ($lunchDiff !== null && $lunchDiff <= 5)],
            ['label' => 'Descanso', 'sched' => $d['break_start'] ?? '--:--', 'real' => $d['first_break_time'] ?? '—', 'acum' => $breakAcum, 'diff' => $breakLabel, 'ok' => ($breakDiff !== null && $breakDiff <= 5)],
            ['label' => 'Salida', 'sched' => $d['scheduled_end'] ?? '--:--', 'real' => $d['real_end'] ?? '—', 'acum' => $totalAcum, 'diff' => $endLabel, 'ok' => ($endDiff !== null && $endDiff >= -5)],
        ];
    @endphp

    @if($noSchedule)
        <x-wfm.empty icon="calendar" message="Sin programación para este día." class="h-40" />
    @else
        {{-- Resultado global --}}
        <div class="flex items-center justify-between gap-2 rounded-[6px] border border-wfm-surface-border bg-wfm-surface px-3 py-2.5 mb-3">
            <div>
                @if($adhVal !== null)
                    <span class="text-2xl font-bold font-mono text-wfm-navy-900 dark:text-white tabular-nums">{{ $adhVal }}%</span>
                    <span class="ml-2 text-[11px] text-wfm-surface-muted">de la jornada dentro de lo programado</span>
                @else
                    <span class="text-2xl font-bold font-mono text-wfm-surface-muted tabular-nums">—</span>
                    <span class="ml-2 text-[11px] text-wfm-surface-muted">aún no calculable hoy</span>
                @endif
            </div>
            @if($adhVal !== null)
                <x-wfm.adherence-badge :value="$adhVal" />
            @endif
        </div>

        <x-wfm.table :headers="['', 'Programado', 'Real', 'Acumulado', 'Estado']" compact>
            @foreach($compliance as $c)
                <flux:table.row>
                    <flux:table.cell class="font-medium text-xs">{{ $c['label'] }}</flux:table.cell>
                    <flux:table.cell><span class="font-mono text-xs">{{ $c['sched'] }}</span></flux:table.cell>
                    <flux:table.cell><span class="font-mono text-xs">{{ $c['real'] }}</span></flux:table.cell>
                    <flux:table.cell><span class="font-mono text-xs">{{ $c['acum'] }}</span></flux:table.cell>
                    <flux:table.cell>
                        <x-wfm.agent-status :status="$c['ok'] ? 'available' : 'busy'" :label="$c['diff']" size="xs" />
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
            @if(!empty($d['intraday_activities']))
                @foreach($d['intraday_activities'] as $ia)
                    <flux:table.row>
                        <flux:table.cell class="font-medium text-xs">{{ $ia['name'] }}</flux:table.cell>
                        <flux:table.cell><span class="font-mono text-xs">{{ $ia['start'] }} - {{ $ia['end'] }}</span></flux:table.cell>
                        <flux:table.cell colspan="2" class="text-xs text-wfm-surface-muted">Actividad intradía</flux:table.cell>
                        <flux:table.cell><x-wfm.agent-status status="available" label="Programada" size="xs" /></flux:table.cell>
                    </flux:table.row>
                @endforeach
            @endif
        </x-wfm.table>
        <p class="mt-2 text-[11px] text-wfm-surface-muted">Las diferencias se muestran en minutos frente a lo programado, con criterio operativo.</p>
        @if($d['has_exceptions'] ?? false)
            <div class="mt-2 flex items-center gap-1.5 text-xs text-wfm-warning">
                <flux:icon.exclamation-triangle class="w-3.5 h-3.5" />
                <span>Con excepción de horario</span>
            </div>
        @endif
    @endif
</x-wfm.section>
