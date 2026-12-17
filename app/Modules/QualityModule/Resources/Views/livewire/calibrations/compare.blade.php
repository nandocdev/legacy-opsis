@php
    $metrics = $comparison['metrics'] ?? [];
    $scoreMetrics = $comparison['score_metrics'] ?? [];
@endphp

<div class="space-y-6">
    <x-wfm.page-header
        :title="'Comparación — ' . $session->title"
        :description="$session->code . ' · ' . ($session->employee?->full_name ?? 'Agente') . ' · ' . ($session->formVersion?->form?->name ?? 'Formulario') . ' v' . ($session->formVersion?->version ?? '—')"
    >
        <x-slot:actions>
            @can('viewResult', $session)
                <flux:button href="{{ route('quality.calibrations.show', $session->id) }}" variant="primary" icon="lock-closed" wire:navigate>Ver resultado</flux:button>
            @endcan
            <flux:button href="{{ route('quality.calibrations.show', $session->id) }}" variant="ghost" icon="arrow-left" wire:navigate>Volver a la sesión</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    @if($comparisonError)
        <flux:callout color="amber" icon="exclamation-triangle">
            {{ $comparisonError }}
        </flux:callout>
    @endif

    @if($comparison)
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <x-wfm.kpi label="Rango de scores" :value="$scoreMetrics['range'] . ' pts'" color="info" />
            <x-wfm.kpi label="Concordancia" :value="($metrics['agreement_percentage'] ?? '—') . '%'" color="success" />
            <x-wfm.kpi label="Criterios divergentes" :value="$metrics['divergent_criteria']" color="warning" />
            <x-wfm.kpi label="Diferencias N/A" :value="$metrics['na_divergent_criteria']" color="warning" />
            <x-wfm.kpi label="Diferencias red flag" :value="$metrics['red_flag_divergences']" color="danger" />
        </div>

        <flux:callout color="sky" icon="information-circle">
            Las métricas son descriptivas de esta sesión. No representan un score oficial ni evidencia estadística concluyente.
        </flux:callout>

        <x-wfm.section title="Resumen de la sesión">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                <div><p class="kpi-label">Interacción</p><p>#{{ $session->interaction_id ?? $session->call_record_id }} · {{ $session->queue?->name }}@if($session->interaction) · {{ $session->interaction->source_type->label() }}@endif</p></div>
                <div><p class="kpi-label">Agente</p><p>{{ $session->employee?->full_name }}</p></div>
                <div><p class="kpi-label">Facilitador</p><p>{{ $session->facilitator?->name ?? '—' }}</p></div>
                <div><p class="kpi-label">Estado</p><flux:badge size="sm" color="violet">{{ $session->status->label() }}</flux:badge></div>
            </div>
        </x-wfm.section>

        <x-wfm.section title="Puntuaciones por evaluador">
            <x-wfm.table :headers="[
                ['label' => 'Evaluador'],
                ['label' => 'Base', 'numeric' => true],
                ['label' => 'Final', 'numeric' => true],
                ['label' => 'Clasificación'],
                ['label' => 'Criterios', 'numeric' => true],
                ['label' => 'N/A', 'numeric' => true],
                ['label' => 'Red flags', 'numeric' => true],
            ]" compact>
                @foreach($comparison['evaluators'] as $evaluator)
                    <flux:table.row :key="$evaluator['participant_id']">
                        <flux:table.cell class="text-sm">{{ $evaluator['user_name'] }}</flux:table.cell>
                        <flux:table.cell class="text-right text-sm tabular-nums">{{ $evaluator['score_base'] ?? '—' }}</flux:table.cell>
                        <flux:table.cell class="text-right text-sm font-semibold tabular-nums">{{ $evaluator['score_final'] ?? '—' }}</flux:table.cell>
                        <flux:table.cell class="text-sm">{{ $evaluator['classification'] ?? '—' }}</flux:table.cell>
                        <flux:table.cell class="text-right text-sm tabular-nums">{{ $evaluator['criteria_evaluated'] }}</flux:table.cell>
                        <flux:table.cell class="text-right text-sm tabular-nums">{{ $evaluator['na_count'] }}</flux:table.cell>
                        <flux:table.cell class="text-right text-sm tabular-nums">{{ $evaluator['red_flag_count'] }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </x-wfm.table>

            <div class="grid grid-cols-2 md:grid-cols-6 gap-3 mt-3 text-xs">
                <div><p class="kpi-label">Mínimo</p><p class="font-semibold">{{ $scoreMetrics['min'] }}</p></div>
                <div><p class="kpi-label">Máximo</p><p class="font-semibold">{{ $scoreMetrics['max'] }}</p></div>
                <div><p class="kpi-label">Media</p><p class="font-semibold">{{ $scoreMetrics['mean'] }}</p></div>
                <div><p class="kpi-label">Mediana</p><p class="font-semibold">{{ $scoreMetrics['median'] }}</p></div>
                <div><p class="kpi-label">Dif. media abs.</p><p class="font-semibold">{{ $scoreMetrics['average_absolute_difference'] }}</p></div>
                <div>
                    <p class="kpi-label">Umbral</p>
                    <p class="font-semibold">
                        {{ $scoreMetrics['threshold'] }} pts
                        @if($scoreMetrics['threshold_exceeded'])
                            <flux:badge size="sm" color="red">Superado</flux:badge>
                        @endif
                    </p>
                </div>
            </div>
        </x-wfm.section>

        <x-wfm.section title="Métricas de concordancia">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                <div><p class="kpi-label">Criterios comparables</p><p class="font-semibold">{{ $metrics['comparable_criteria'] }}</p></div>
                <div><p class="kpi-label">Concordancia exacta</p><p class="font-semibold">{{ $metrics['exact_agreement'] }}</p></div>
                <div><p class="kpi-label">Incompletos</p><p class="font-semibold">{{ $metrics['incomplete_criteria'] }}</p></div>
                <div><p class="kpi-label">Diferencia de puntuación</p><p class="font-semibold">{{ $metrics['score_divergent_criteria'] }}</p></div>
                <div><p class="kpi-label">Diferencia de respuesta</p><p class="font-semibold">{{ $metrics['response_divergent_criteria'] }}</p></div>
                <div><p class="kpi-label">Diferencia de evidencia</p><p class="font-semibold">{{ $metrics['evidence_divergent_criteria'] }}</p></div>
                <div><p class="kpi-label">Red flags divergentes</p><p class="font-semibold">{{ $metrics['red_flag_divergences'] }}</p></div>
                <div><p class="kpi-label">Criterios divergentes</p><p class="font-semibold">{{ $metrics['divergent_criteria'] }}</p></div>
            </div>
        </x-wfm.section>

        @foreach($comparison['sections'] as $section)
            <x-wfm.section :title="$section['name']">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-wfm-surface-border">
                                <th class="text-left p-2 min-w-56">Criterio</th>
                                <th class="text-right p-2">Peso</th>
                                @foreach($comparison['evaluators'] as $evaluator)
                                    <th class="text-left p-2 min-w-40">{{ $evaluator['user_name'] }}</th>
                                @endforeach
                                <th class="text-left p-2">Estado</th>
                                <th class="text-right p-2">Diferencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($section['criteria'] as $criterion)
                                <tr class="border-b border-wfm-surface-border align-top">
                                    <td class="p-2">
                                        <div class="font-medium">{{ $criterion['label'] }}</div>
                                        <div class="text-slate-400">{{ $criterion['code'] }}</div>
                                    </td>
                                    <td class="p-2 text-right">{{ $criterion['weight'] }}</td>
                                    @foreach($criterion['responses'] as $response)
                                        <td class="p-2">
                                            @if($response['answer'])
                                                <div>{{ $response['answer_label'] }} · {{ $response['points'] }} pts</div>
                                                @if($response['comment'] || $response['evidence'])
                                                    <details class="mt-1">
                                                        <summary class="cursor-pointer text-[10px] text-sky-600">Detalle</summary>
                                                        @if($response['comment'])<p class="mt-1 text-slate-500">{{ $response['comment'] }}</p>@endif
                                                        @if($response['evidence'])<p class="mt-1 text-slate-500">Evidencia: {{ $response['evidence'] }}</p>@endif
                                                    </details>
                                                @endif
                                            @else
                                                <flux:badge size="sm" color="amber">Sin respuesta</flux:badge>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="p-2">
                                        <flux:badge size="sm" color="{{ $criterion['status'] === 'consistent' ? 'green' : ($criterion['status'] === 'incomplete' ? 'amber' : 'red') }}">
                                            {{ $criterion['status_label'] }}
                                        </flux:badge>
                                        @if($criterion['evidence_divergence'])
                                            <div class="mt-1"><flux:badge size="sm" color="amber">Evidencia distinta</flux:badge></div>
                                        @endif
                                    </td>
                                    <td class="p-2 text-right">
                                        {{ $criterion['points_range'] !== null ? $criterion['points_range'] . ' pts' : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-wfm.section>
        @endforeach

        <x-wfm.section title="Hallazgos críticos">
            @forelse($comparison['red_flags'] as $redFlag)
                <div class="p-3 rounded-md bg-slate-50 dark:bg-slate-900 mb-2 last:mb-0">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm">{{ $redFlag['text'] }}</p>
                        <flux:badge size="sm" color="{{ $redFlag['divergent'] ? 'red' : 'green' }}">{{ $redFlag['divergent'] ? 'Divergente' : 'Consistente' }}</flux:badge>
                    </div>
                    <div class="flex flex-wrap gap-3 mt-2 text-xs">
                        @foreach($redFlag['responses'] as $response)
                            <span>{{ $response['user_name'] }}: <strong>{{ $response['selected'] ? 'Marcado' : 'No marcado' }}</strong></span>
                        @endforeach
                    </div>
                </div>
            @empty
                <flux:text size="xs" class="text-slate-400">El formulario no tiene hallazgos críticos configurados.</flux:text>
            @endforelse
        </x-wfm.section>

        <x-wfm.section title="Discrepancias detectadas">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <flux:text size="xs" class="text-slate-500">Diferencias objetivas detectadas en esta sesión. No representan una decisión sobre quién tiene razón.</flux:text>
                <flux:select wire:model.live="discrepancyType" class="!w-56">
                    <option value="">Todos los tipos</option>
                    @foreach($discrepancyTypes as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </flux:select>
            </div>

            @if($discrepancies->isEmpty())
                <x-wfm.empty icon="check-circle" message="No hay discrepancias para el filtro seleccionado." />
            @else
                <div class="space-y-2">
                    @foreach($discrepancies as $discrepancy)
                        <div class="p-3 rounded-md border border-wfm-surface-border bg-white dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-medium">{{ $discrepancy->title }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $discrepancy->type->label() }} · {{ $discrepancy->detected_at?->format('d/m/Y H:i') }}</p>
                                </div>
                                <flux:badge size="sm" color="{{ $discrepancy->status->value === 'open' ? 'amber' : 'slate' }}">{{ $discrepancy->status->label() }}</flux:badge>
                            </div>

                            <div class="mt-2 flex flex-wrap gap-2 text-[10px] text-slate-500">
                                @foreach($discrepancy->participants as $participant)
                                    <span>{{ $participant->user?->name ?? 'Participante' }}</span>
                                @endforeach
                            </div>

                            @if($discrepancy->observed_values)
                                <div class="mt-2 text-xs text-slate-600 dark:text-slate-300">
                                    @foreach(data_get($discrepancy->observed_values, 'responses', []) as $response)
                                        <span class="inline-block mr-3">{{ $response['user_name'] ?? 'Evaluador' }}: {{ $response['answer_label'] ?? ((bool) ($response['selected'] ?? false) ? 'Marcado' : 'No marcado') }} · {{ $response['points'] ?? '—' }} pts</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-wfm.section>
    @endif
</div>
