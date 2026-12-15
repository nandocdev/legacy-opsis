<div class="space-y-6">
    <x-wfm.page-header
        title="Inteligencia de Calidad"
        description="Tendencias comparables, recurrencia, señales determinísticas y oportunidades trazables ({{ $context->periodStart }} — {{ $context->periodEnd }} vs {{ $context->baselineStart }} — {{ $context->baselineEnd }})."
    >
        <x-slot:actions>
            <flux:button href="{{ route('quality.dashboard') }}" variant="ghost" icon="arrow-left" wire:navigate>Panel</flux:button>
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input type="date" wire:model.live="dateFrom" class="!w-36" />
                <flux:input type="date" wire:model.live="dateTo" class="!w-36" />
                <flux:select wire:model.live="queueFilter" placeholder="Cola" class="!w-44">
                    <option value="">Todas</option>
                    @foreach($queues as $queue)
                        <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="teamFilter" placeholder="Equipo" class="!w-40">
                    <option value="">Todos</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="minSampleSize" class="!w-36">
                    <option value="3">Muestra mín. 3</option>
                    <option value="5">Muestra mín. 5</option>
                    <option value="10">Muestra mín. 10</option>
                </flux:select>
                <flux:select wire:model.live="sourceTypeFilter" class="!w-44">
                    <option value="">Todos los orígenes</option>
                    <option value="acd">ACD automático</option>
                    <option value="manual_clip_with_acd">Clip + ACD</option>
                    <option value="manual_clip_manual_metadata">Clip manual</option>
                </flux:select>
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @php $comp = $trends['comparability']; @endphp
    @if($context->sourceType !== null)
        <flux:callout color="sky" icon="funnel">
            Vista segmentada por origen: {{ $context->sourceType === 'acd' ? 'ACD automático' : ($context->sourceType === 'manual_clip_with_acd' ? 'Clip + ACD' : 'Clip manual') }}. El muestreo declarativo (manual) no se agrega con ACD sin esta etiqueta.
        </flux:callout>
    @endif
    @if(! $comp->isComparable)
        <flux:callout color="amber" icon="exclamation-triangle">
            Comparación global no concluyente (actual n={{ $comp->currentSampleSize }}, base n={{ $comp->baselineSampleSize }}, mínimo requerido={{ $comp->minSampleSize }}).
            Limitaciones: {{ implode(', ', $comp->limitations) }}.
        </flux:callout>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-wfm.kpi
            label="Promedio período actual"
            :value="$trends['overall']->currentAverage !== null ? $trends['overall']->currentAverage.'%' : '—'"
            color="info"
        />
        <x-wfm.kpi
            label="Variación vs base"
            :value="$trends['overall']->delta !== null ? ($trends['overall']->delta > 0 ? '+' : '').$trends['overall']->delta.' pts' : 'No comparable'"
            :color="$trends['overall']->direction === 'improving' ? 'success' : ($trends['overall']->direction === 'declining' ? 'danger' : 'zinc')"
        />
        <x-wfm.kpi label="Señales de riesgo" :value="$signals->count()" :color="$signals->isNotEmpty() ? 'danger' : 'success'" />
        <x-wfm.kpi label="Oportunidades detectadas" :value="$opportunities->count()" color="warning" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-wfm.section title="Señales de riesgo determinísticas">
            @forelse($signals as $signal)
                <div class="p-3 rounded-md border border-slate-200 mb-2 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-slate-900">{{ $signal->entityLabel }}</span>
                        <flux:badge size="sm" color="{{ $signal->severity === 'high' ? 'red' : 'amber' }}">
                            {{ strtoupper($signal->severity) }}
                        </flux:badge>
                    </div>
                    <p class="text-xs text-slate-700">{{ $signal->explanation }}</p>
                    <p class="text-[11px] text-slate-500">Observado: {{ $signal->observedMetric }} · Base: {{ $signal->baseline }} · Regla: {{ $signal->rule }}</p>
                </div>
            @empty
                <x-wfm.empty icon="shield-check" message="No se detectaron señales de riesgo con la muestra actual." />
            @endforelse
        </x-wfm.section>

        <x-wfm.section title="Oportunidades de mejora identificadas">
            @forelse($opportunities as $opp)
                <div class="p-3 rounded-md border border-slate-200 mb-2 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-slate-900">{{ $opp->title }}</span>
                        <flux:badge size="sm" color="{{ $opp->priority === 'high' ? 'red' : 'sky' }}">{{ $opp->area }}</flux:badge>
                    </div>
                    <p class="text-xs text-slate-700"><strong>Observación:</strong> {{ $opp->observation }}</p>
                    <p class="text-xs text-slate-600"><strong>Interpretación:</strong> {{ $opp->interpretation }}</p>
                    <p class="text-xs text-slate-600"><strong>Recomendación:</strong> {{ $opp->recommendation }}</p>
                </div>
            @empty
                <x-wfm.empty icon="light-bulb" message="Sin oportunidades prioritarias en el período." />
            @endforelse
        </x-wfm.section>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-wfm.section title="Criterios con recurrencia de incumplimiento">
            <x-wfm.table :headers="[['label' => 'Criterio'], ['label' => 'Incumplimientos', 'numeric' => true], ['label' => 'Tasa', 'numeric' => true]]" compact>
                @forelse($recurring['by_criterion']->take(10) as $pattern)
                    <flux:table.row :key="$pattern->entityId">
                        <flux:table.cell class="text-xs">
                            {{ $pattern->label }}
                            @if(! $pattern->meetsMinSample)
                                <flux:badge size="xs" color="zinc">Muestra baja</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-right text-xs tabular-nums">{{ $pattern->occurrences }} / {{ $pattern->denominator }}</flux:table.cell>
                        <flux:table.cell class="text-right text-xs font-semibold tabular-nums">{{ $pattern->rate }}%</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3">
                            <x-wfm.empty icon="check-circle" message="Sin criterios con incumplimientos en el período." />
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
        </x-wfm.section>

        <x-wfm.section title="Evolución observada posterior a coaching">
            <x-wfm.table :headers="[['label' => 'Agente'], ['label' => 'Pre / Post'], ['label' => 'Cambio', 'numeric' => true]]" compact>
                @forelse($coaching->take(10) as $row)
                    <flux:table.row :key="$row->sessionId">
                        <flux:table.cell class="text-xs">
                            <div class="font-medium">{{ $row->employeeName }}</div>
                            <div class="text-[11px] text-slate-400">Sesión {{ $row->interventionDate }} · {{ $row->commitmentsCompleted }}/{{ $row->commitmentsTotal }} compromisos</div>
                        </flux:table.cell>
                        <flux:table.cell class="text-xs tabular-nums">
                            {{ $row->preAverage !== null ? $row->preAverage.'%' : '—' }} (n={{ $row->preSampleSize }}) →
                            {{ $row->postAverage !== null ? $row->postAverage.'%' : '—' }} (n={{ $row->postSampleSize }})
                        </flux:table.cell>
                        <flux:table.cell class="text-right text-xs tabular-nums">
                            @if($row->delta !== null)
                                <flux:badge size="sm" color="{{ $row->observedOutcome === 'favorable_change' ? 'green' : ($row->observedOutcome === 'unfavorable_change' ? 'red' : 'zinc') }}">
                                    {{ $row->delta > 0 ? '+' : '' }}{{ $row->delta }} pts
                                </flux:badge>
                            @else
                                <flux:badge size="sm" color="zinc">Sin evidencia</flux:badge>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3">
                            <x-wfm.empty icon="academic-cap" message="Sin sesiones de coaching completadas en la ventana analizada." />
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
        </x-wfm.section>
    </div>
</div>
