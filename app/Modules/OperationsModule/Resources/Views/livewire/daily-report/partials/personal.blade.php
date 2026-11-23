@php
    $stateLabels = [
        'TALKING' => 'En llamada',
        'READY' => 'Disponible',
        'NOT_READY' => 'No disponible',
        'NOT READY' => 'No disponible',
        'WORK' => 'Trabajo posterior',
        'ACW' => 'Trabajo posterior',
        'HOLD' => 'En espera',
        'RESERVED' => 'Reservado',
        'OUTBOUND' => 'Saliente',
        'LOGOUT' => 'Desconectado',
        'OFFLINE' => 'Desconectado',
        'UNKNOWN' => 'Sin estado',
    ];
    $stateLabel = $stateLabels[strtoupper(trim((string) $operator['current_state']))] ?? $operator['current_state'];
@endphp

<div class="space-y-3" data-tour="daily-report-content">
    <div class="flex flex-col gap-3 rounded-md border border-wfm-hairline bg-white p-3.5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded bg-wfm-command text-sm font-bold text-white" aria-hidden="true">
                {{ \Illuminate\Support\Str::of($operator['full_name'])->explode(' ')->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}
            </div>
            <div class="min-w-0">
                <p class="type-headline-md truncate text-slate-900">{{ $operator['full_name'] }}</p>
                <p class="type-body-dense truncate text-slate-500">
                    {{ $operator['position_name'] ?? 'Sin cargo' }} · {{ $operator['team_name'] ?? 'Sin equipo' }}
                    @if($operator['username'])
                        · {{ '@'.$operator['username'] }}
                    @endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($operator['is_today'])
                <x-wfm.status-badge dimension="operational"
                    :state="$operator['is_connected'] ? 'active' : 'offline'"
                    :label="$operator['is_connected'] ? $stateLabel : 'Desconectado'" />
            @elseif($operator['has_activity'])
                <span class="badge-wfm-info"><span aria-hidden="true">●</span>Actividad registrada</span>
            @else
                <span class="badge-wfm-desconectado"><span aria-hidden="true">○</span>Sin actividad registrada</span>
            @endif
            @if($operator['is_late'])
                <span class="badge-wfm-pausa"><span aria-hidden="true">▲</span>Tardanza {{ $operator['late_minutes'] > 0 ? '+'.$operator['late_minutes'].' min' : '< 1 min' }}</span>
            @endif
            @if($operator['has_exceptions'])
                <span class="badge-wfm-critical"><span aria-hidden="true">◆</span>Excepción de horario</span>
            @endif
            @if($operator['data_incomplete'])
                <span class="badge-wfm-desconectado"><span aria-hidden="true">?</span>Datos incompletos</span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <div class="kpi-card-wfm">
            <div class="flex items-center justify-between gap-2">
                <p class="type-label-caps text-slate-500">Entrada</p>
                <flux:icon.arrow-right-circle class="h-4 w-4 text-wfm-operational" />
            </div>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <div>
                    <p class="type-body-dense text-slate-500">Programada</p>
                    <p class="type-kpi-val text-slate-900">{{ $operator['scheduled_entry'] }}@if($operator['scheduled_end'])<span class="text-sm text-slate-400">–{{ $operator['scheduled_end'] }}</span>@endif</p>
                </div>
                <div>
                    <p class="type-body-dense text-slate-500">Real</p>
                    <p class="type-kpi-val {{ $operator['realtime_entry'] ? ($operator['is_late'] ? 'text-amber-700' : 'text-emerald-700') : 'text-slate-400' }}">
                        {{ $operator['realtime_entry'] ?? '—' }}
                    </p>
                </div>
            </div>
            @if($operator['entry_diff_minutes'] !== null)
                <p class="type-body-dense mt-1 text-slate-500">
                    Desviación: {{ $operator['entry_diff_minutes'] > 0 ? '+' : '' }}{{ $operator['entry_diff_minutes'] }} min
                </p>
            @elseif($operator['has_schedule'])
                <p class="type-body-dense mt-1 text-amber-700">Sin marcaje de entrada registrado.</p>
            @endif
        </div>

        <div class="kpi-card-wfm">
            <div class="flex items-center justify-between gap-2">
                <p class="type-label-caps text-slate-500">Almuerzo</p>
                <flux:icon.clock class="h-4 w-4 text-wfm-break" />
            </div>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <div>
                    <p class="type-body-dense text-slate-500">Programado</p>
                    <p class="type-body-base font-semibold text-slate-900">{{ $operator['scheduled_lunch'] ?? '—' }}</p>
                </div>
                <div>
                    <p class="type-body-dense text-slate-500">Real</p>
                    <p class="type-body-base font-semibold {{ $operator['realtime_lunch_seconds'] > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                        {{ $operator['realtime_lunch_seconds'] > 0 ? gmdate('H:i:s', (int) $operator['realtime_lunch_seconds']) : '—' }}
                    </p>
                </div>
            </div>
            @if($operator['lunch_duration'] > 0)
                <p class="type-body-dense mt-1 text-slate-500">Duración programada: {{ $operator['lunch_duration'] }} min</p>
            @endif
        </div>

        <div class="kpi-card-wfm">
            <div class="flex items-center justify-between gap-2">
                <p class="type-label-caps text-slate-500">Descanso</p>
                <flux:icon.clock class="h-4 w-4 text-wfm-success" />
            </div>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <div>
                    <p class="type-body-dense text-slate-500">Programado</p>
                    <p class="type-body-base font-semibold text-slate-900">{{ $operator['scheduled_break'] ?? '—' }}</p>
                </div>
                <div>
                    <p class="type-body-dense text-slate-500">Real</p>
                    <p class="type-body-base font-semibold {{ $operator['realtime_break_seconds'] > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                        {{ $operator['realtime_break_seconds'] > 0 ? gmdate('H:i:s', (int) $operator['realtime_break_seconds']) : '—' }}
                    </p>
                </div>
            </div>
            @if($operator['break_duration'] > 0)
                <p class="type-body-dense mt-1 text-slate-500">Duración programada: {{ $operator['break_duration'] }} min</p>
            @endif
        </div>
    </div>

    @include('operations::livewire.daily-report.partials.operator-detail', [
        'row' => $operator,
        'canViewOperatorDetail' => $canViewOperatorDetail,
    ])
</div>
