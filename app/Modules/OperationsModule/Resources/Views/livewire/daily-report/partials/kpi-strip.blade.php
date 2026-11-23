@php
    $ahtLabel = $summary->ahtSeconds !== null ? sprintf('%02d:%02d', intdiv((int) $summary->ahtSeconds, 60), (int) $summary->ahtSeconds % 60) : '—';
    $occupancyLabel = $summary->connectedSeconds > 0 ? number_format($summary->occupancyPct, 1).'%' : '—';
    $productivityLabel = $summary->connectedSeconds > 0 ? number_format($summary->productivityPct, 1).'%' : '—';
    $incidentsLabel = $summary->operatorsTotal > 0 ? (string) $summary->incidentsCount : '—';
    $activeRatio = $summary->activeRatioPct();
    $handledRatio = $summary->handledRatioPct();
@endphp

<div class="grid grid-cols-1 gap-3 xl:grid-cols-12" data-tour="daily-report-kpis">
    {{-- Indicador principal: volumen --}}
    <div class="kpi-card-wfm xl:col-span-4">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <p class="type-label-caps text-slate-500">Llamadas atendidas</p>
                    <flux:tooltip content="Contactos con disposición atendida en las colas del alcance seleccionado.">
                        <button type="button" class="text-slate-400 hover:text-slate-600" aria-label="Definición de llamadas atendidas">
                            <flux:icon.information-circle class="h-3.5 w-3.5" />
                        </button>
                    </flux:tooltip>
                </div>
                <p class="type-display-kpi mt-1 text-slate-900">{{ number_format($summary->callsHandled) }}</p>
                <p class="type-body-dense mt-0.5 text-slate-500">
                    {{ number_format($summary->callsOffered) }} ofrecidas ·
                    {{ number_format($summary->callsAbandoned) }} abandonadas
                </p>
            </div>
            <div class="rounded bg-wfm-soft p-2 text-wfm-operational" style="border-radius: 4px">
                <flux:icon.phone class="h-5 w-5" />
            </div>
        </div>
        <div class="mt-3 flex items-center gap-2">
            <div class="h-1.5 flex-1 overflow-hidden rounded bg-wfm-soft">
                <div class="h-full rounded bg-wfm-operational" style="width: {{ $handledRatio }}%"></div>
            </div>
            <span class="type-data text-slate-600">{{ number_format($handledRatio, 1) }}%</span>
        </div>
        <p class="type-body-dense mt-1 text-slate-400">Atendidas sobre ofrecidas</p>
    </div>

    {{-- Indicador principal: dotación --}}
    <div class="kpi-card-wfm xl:col-span-3">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <p class="type-label-caps text-slate-500">Operadores</p>
                    <flux:tooltip content="Activos: operadores con tiempo conectado o estado de conexión vigente. Programados: operadores con horario asignado.">
                        <button type="button" class="text-slate-400 hover:text-slate-600" aria-label="Definición de operadores activos y programados">
                            <flux:icon.information-circle class="h-3.5 w-3.5" />
                        </button>
                    </flux:tooltip>
                </div>
                <p class="type-kpi-val mt-1 text-slate-900">
                    {{ $summary->operatorsConnected }}
                    <span class="text-sm font-semibold text-slate-400">/ {{ $summary->operatorsScheduled }}</span>
                </p>
                <p class="type-body-dense mt-0.5 text-slate-500">
                    {{ $summary->operatorsConnected }} activos · {{ $summary->operatorsScheduled }} programados
                </p>
            </div>
            <div class="rounded bg-wfm-soft p-2 text-wfm-available" style="border-radius: 4px">
                <flux:icon.signal class="h-5 w-5" />
            </div>
        </div>
        <div class="mt-3 flex items-center gap-2">
            <div class="h-1.5 flex-1 overflow-hidden rounded bg-wfm-soft">
                <div class="h-full rounded bg-wfm-available" style="width: {{ $activeRatio }}%"></div>
            </div>
            <span class="type-data text-slate-600">{{ number_format($activeRatio, 1) }}%</span>
        </div>
        <p class="type-body-dense mt-1 text-slate-400">Activos sobre programados</p>
    </div>

    {{-- Indicadores secundarios --}}
    <div class="grid grid-cols-2 gap-3 xl:col-span-5">
        <div class="kpi-card-wfm">
            <div class="flex items-center gap-1.5">
                <p class="type-label-caps text-slate-500">AHT</p>
                <flux:tooltip content="Average Handle Time: (Talk + Hold + ACW) / llamadas atendidas. Se calcula a nivel de contacto.">
                    <button type="button" class="text-slate-400 hover:text-slate-600" aria-label="Definición de AHT">
                        <flux:icon.information-circle class="h-3.5 w-3.5" />
                    </button>
                </flux:tooltip>
            </div>
            <p class="type-kpi-val mt-1 {{ $summary->ahtSeconds !== null ? 'text-slate-900' : 'text-slate-400' }}">{{ $ahtLabel }}</p>
            <p class="type-body-dense mt-0.5 text-slate-500">
                {{ $summary->ahtSeconds !== null ? 'Por llamada atendida' : 'Sin llamadas atendidas' }}
            </p>
        </div>

        <div class="kpi-card-wfm">
            <div class="flex items-center gap-1.5">
                <p class="type-label-caps text-slate-500">Ocupación</p>
                <flux:tooltip content="(Talk + Hold + ACW) / (tiempo conectado − tiempo auxiliar). No es productividad.">
                    <button type="button" class="text-slate-400 hover:text-slate-600" aria-label="Definición de ocupación">
                        <flux:icon.information-circle class="h-3.5 w-3.5" />
                    </button>
                </flux:tooltip>
            </div>
            <p class="type-kpi-val mt-1 {{ $summary->connectedSeconds > 0 ? 'text-slate-900' : 'text-slate-400' }}">{{ $occupancyLabel }}</p>
            <p class="type-body-dense mt-0.5 text-slate-500">
                {{ $summary->connectedSeconds > 0 ? 'Trabajo efectivo / disponible' : 'Sin tiempo conectado' }}
            </p>
        </div>

        <div class="kpi-card-wfm">
            <div class="flex items-center gap-1.5">
                <p class="type-label-caps text-slate-500">Productividad</p>
                <flux:tooltip content="Tiempo productivo (Talk + Hold + ACW + Reservado + Saliente) / tiempo conectado. READY no cuenta como productivo.">
                    <button type="button" class="text-slate-400 hover:text-slate-600" aria-label="Definición de productividad">
                        <flux:icon.information-circle class="h-3.5 w-3.5" />
                    </button>
                </flux:tooltip>
            </div>
            <p class="type-kpi-val mt-1 {{ $summary->connectedSeconds > 0 ? 'text-slate-900' : 'text-slate-400' }}">{{ $productivityLabel }}</p>
            <p class="type-body-dense mt-0.5 text-slate-500">
                {{ $summary->connectedSeconds > 0 ? 'Tiempo productivo / conectado' : 'Sin tiempo conectado' }}
            </p>
        </div>

        <div class="kpi-card-wfm {{ $summary->incidentsCount > 0 ? 'kpi-card-accent-warning' : 'kpi-card-accent-healthy' }}">
            <div class="flex items-center gap-1.5">
                <p class="type-label-caps text-slate-500">Incidencias</p>
                <flux:tooltip content="Operadores con tardanza, excepción registrada o datos incompletos. Es una señal para revisión, no una sanción.">
                    <button type="button" class="text-slate-400 hover:text-slate-600" aria-label="Definición de incidencias">
                        <flux:icon.information-circle class="h-3.5 w-3.5" />
                    </button>
                </flux:tooltip>
            </div>
            <p class="type-kpi-val mt-1 {{ $summary->incidentsCount > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ $incidentsLabel }}</p>
            <p class="type-body-dense mt-0.5 text-slate-500">
                {{ $summary->incidentsCount > 0
                    ? $summary->lateCount.' tardanzas · '.$summary->exceptionCount.' excepciones · '.$summary->incompleteCount.' datos incompletos'
                    : 'Sin incidencias detectadas' }}
            </p>
        </div>
    </div>
</div>
