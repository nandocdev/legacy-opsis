@php
    $comparison = $snapshot['comparison'] ?? [];
    $evaluators = $comparison['evaluators'] ?? [];
    $scoreMetrics = $comparison['score_metrics'] ?? [];
    $metrics = $comparison['metrics'] ?? [];
    $counts = $snapshot['counts'] ?? [];
    $consensus = $snapshot['consensus'] ?? [];
@endphp

<div class="space-y-4">
    <x-wfm.section title="Resumen del resultado">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
            <div><p class="kpi-label">Código</p><p>{{ $snapshot['session']['code'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Agente</p><p>{{ $snapshot['session']['employee'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Formulario</p><p>{{ $snapshot['session']['form'] ?? '—' }} v{{ $snapshot['session']['form_version'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Facilitador</p><p>{{ $snapshot['session']['facilitator'] ?? '—' }}</p></div>
        </div>
        <p class="mt-3 text-sm whitespace-pre-line">{{ $snapshot['summary'] ?? '—' }}</p>
    </x-wfm.section>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <x-wfm.kpi label="Evaluadores válidos" :value="$counts['evaluations_valid'] ?? 0" color="info" />
        <x-wfm.kpi label="Rango de scores" :value="($scoreMetrics['range'] ?? '—') . ' pts'" color="info" />
        <x-wfm.kpi label="Concordancia" :value="($metrics['agreement_percentage'] ?? '—') . '%'" color="success" />
        <x-wfm.kpi label="Discrepancias" :value="$counts['discrepancies_total'] ?? 0" color="warning" />
        <x-wfm.kpi label="Acuerdos" :value="$counts['agreements_total'] ?? 0" color="violet" />
        <x-wfm.kpi label="Recomendaciones" :value="$counts['recommendations_total'] ?? 0" color="info" />
    </div>

    <x-wfm.section title="Puntuaciones individuales">
        <x-wfm.table :headers="[
            ['label' => 'Evaluador'],
            ['label' => 'Base', 'numeric' => true],
            ['label' => 'Final', 'numeric' => true],
            ['label' => 'Clasificación'],
            ['label' => 'Criterios', 'numeric' => true],
            ['label' => 'N/A', 'numeric' => true],
            ['label' => 'Red flags', 'numeric' => true],
        ]" compact>
            @foreach($evaluators as $evaluator)
                <flux:table.row :key="$evaluator['participant_id']">
                    <flux:table.cell class="text-sm">{{ $evaluator['user_name'] }}</flux:table.cell>
                    <flux:table.cell class="text-right text-sm tabular-nums">{{ $evaluator['score_base'] ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-right text-sm font-semibold tabular-nums">{{ $evaluator['score_final'] ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-sm">{{ $evaluator['classification'] ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-right text-sm">{{ $evaluator['criteria_evaluated'] }}</flux:table.cell>
                    <flux:table.cell class="text-right text-sm">{{ $evaluator['na_count'] }}</flux:table.cell>
                    <flux:table.cell class="text-right text-sm">{{ $evaluator['red_flag_count'] }}</flux:table.cell>
                </flux:table.row>
            @endforeach
        </x-wfm.table>

        <div class="grid grid-cols-2 md:grid-cols-6 gap-3 mt-3 text-xs">
            <div><p class="kpi-label">Mínimo</p><p class="font-semibold">{{ $scoreMetrics['min'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Máximo</p><p class="font-semibold">{{ $scoreMetrics['max'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Media</p><p class="font-semibold">{{ $scoreMetrics['mean'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Mediana</p><p class="font-semibold">{{ $scoreMetrics['median'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Dif. media abs.</p><p class="font-semibold">{{ $scoreMetrics['average_absolute_difference'] ?? '—' }}</p></div>
            <div><p class="kpi-label">Umbral</p><p class="font-semibold">{{ $scoreMetrics['threshold'] ?? '—' }} pts</p></div>
        </div>
    </x-wfm.section>

    <x-wfm.section title="Discrepancias y desenlaces">
        @forelse($snapshot['discrepancies'] ?? [] as $discrepancy)
            <div class="p-3 rounded-md border border-wfm-surface-border bg-white dark:bg-slate-900 mb-2 last:mb-0">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-medium">{{ $discrepancy['title'] }}</p>
                        <p class="text-[10px] text-slate-400">{{ $discrepancy['type_label'] }} · {{ $discrepancy['criteria_code'] ?? $discrepancy['red_flag_text'] ?? '' }}@if($discrepancy['criteria_section'] ?? null) · {{ $discrepancy['criteria_section'] }}@endif</p>
                    </div>
                    <flux:badge size="sm" color="{{ $discrepancy['status'] === 'resolved' ? 'green' : 'red' }}">{{ $discrepancy['status_label'] }}</flux:badge>
                </div>
                <div class="mt-2 grid grid-cols-1 md:grid-cols-3 gap-2 text-xs">
                    <div><p class="kpi-label">Resultado</p><p>{{ $discrepancy['resolution_type_label'] ?? '—' }}</p></div>
                    <div><p class="kpi-label">Responsable</p><p>{{ $discrepancy['resolved_by_name'] ?? '—' }}</p></div>
                    <div><p class="kpi-label">Fecha</p><p>{{ $discrepancy['resolved_at'] ? \Illuminate\Support\Carbon::parse($discrepancy['resolved_at'])->format('d/m/Y H:i') : '—' }}</p></div>
                </div>
                <p class="mt-2 text-xs whitespace-pre-line">{{ $discrepancy['resolution'] ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Justificación: {{ $discrepancy['resolution_justification'] ?? '—' }}</p>
            </div>
        @empty
            <x-wfm.empty icon="check-circle" message="No se detectaron discrepancias." />
        @endforelse
    </x-wfm.section>

    <x-wfm.section title="Acuerdos y posturas">
        @forelse($snapshot['agreements'] ?? [] as $agreement)
            <div class="p-3 rounded-md border border-wfm-surface-border bg-white dark:bg-slate-900 mb-2 last:mb-0">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-medium">{{ $agreement['criteria_code'] ?? 'Acuerdo general' }} · {{ $agreement['criteria_text'] ?? '' }}</p>
                        <p class="text-[10px] text-slate-400">{{ $agreement['outcome_label'] }} · {{ $agreement['form_section_name'] ?? 'Sin sección' }} · {{ $agreement['recorded_by_name'] ?? '—' }}</p>
                    </div>
                    <flux:badge size="sm" color="violet">{{ $agreement['status_label'] }}</flux:badge>
                </div>
                <p class="mt-2 text-xs whitespace-pre-line">{{ $agreement['interpretation'] }}</p>
                <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Justificación: {{ $agreement['justification'] }}</p>
                @if($agreement['evidence'] ?? null)
                    <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Evidencia: {{ $agreement['evidence'] }}</p>
                @endif
                @if($agreement['observations'] ?? null)
                    <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Observaciones: {{ $agreement['observations'] }}</p>
                @endif
                @if($agreement['stances'] !== [])
                    <div class="mt-2 flex flex-wrap gap-2 text-[10px]">
                        @foreach($agreement['stances'] as $stance)
                            <span class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800">{{ $stance['user_name'] }}: {{ $stance['stance_label'] }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <flux:text size="xs" class="text-slate-400">No se registraron acuerdos.</flux:text>
        @endforelse
    </x-wfm.section>

    <x-wfm.section title="Recomendaciones">
        @forelse($snapshot['recommendations'] ?? [] as $recommendation)
            <div class="p-3 rounded-md border border-wfm-surface-border bg-white dark:bg-slate-900 mb-2 last:mb-0">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-medium">{{ $recommendation['title'] }}</p>
                        <p class="text-[10px] text-slate-400">{{ $recommendation['type_label'] }} · {{ $recommendation['priority_label'] }}</p>
                    </div>
                    <flux:badge size="sm" color="{{ $recommendation['status'] === 'open' ? 'amber' : 'slate' }}">{{ $recommendation['status_label'] }}</flux:badge>
                </div>
                <p class="mt-2 text-xs whitespace-pre-line">{{ $recommendation['description'] }}</p>
                @if($recommendation['follow_up_user_name'] || ($recommendation['follow_up_at'] ?? null))
                    <p class="mt-1 text-[10px] text-slate-400">
                        Seguimiento: {{ $recommendation['follow_up_user_name'] ?? 'Sin responsable' }}
                        @if($recommendation['follow_up_at'] ?? null)
                            · {{ \Illuminate\Support\Carbon::parse($recommendation['follow_up_at'])->format('d/m/Y H:i') }}
                        @endif
                    </p>
                @endif
                @if($recommendation['observations'] ?? null)
                    <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Observaciones: {{ $recommendation['observations'] }}</p>
                @endif
            </div>
        @empty
            <flux:text size="xs" class="text-slate-400">No se registraron recomendaciones.</flux:text>
        @endforelse
    </x-wfm.section>

    <x-wfm.section title="Consenso y conclusión">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
            <div>
                <p class="kpi-label">Puntuación consensuada</p>
                <p class="font-semibold">{{ $consensus['score'] ?? 'No definida' }}{{ isset($consensus['score']) ? ' pts' : '' }}</p>
            </div>
            <div>
                <p class="kpi-label">Generado por</p>
                <p>{{ $snapshot['generated_by_name'] ?? '—' }}</p>
            </div>
            <div class="md:col-span-2">
                <p class="kpi-label">Justificación del consenso</p>
                <p class="whitespace-pre-line">{{ $consensus['justification'] ?? 'No aplica' }}</p>
            </div>
            <div class="md:col-span-2">
                <p class="kpi-label">Conclusiones</p>
                <p class="whitespace-pre-line">{{ $snapshot['conclusions'] ?? '—' }}</p>
            </div>
            <div class="md:col-span-2">
                <p class="kpi-label">Observaciones del facilitador</p>
                <p class="whitespace-pre-line">{{ $snapshot['facilitator_observations'] ?? '—' }}</p>
            </div>
        </div>
    </x-wfm.section>
</div>
