@php
    $isCalibration = $evaluation->evaluation_purpose === App\Modules\QualityModule\Enums\EvaluationPurpose::Calibration;
    $calibrationSession = $evaluation->calibrationParticipant?->session;
    $backUrl = $isCalibration && $calibrationSession
        ? route('quality.calibrations.show', $calibrationSession->id)
        : route('quality.evaluations.index');
@endphp

<div class="space-y-6">
    <x-wfm.page-header
        :title="($isCalibration ? 'Evaluación de calibración — ' : 'Resultado — ') . ($evaluation->employee?->full_name ?? 'Agente')"
        :description="($isCalibration && $calibrationSession ? 'Sesión ' . $calibrationSession->code . ' · ' : '') . 'Interacción #' . ($evaluation->call_record_id ?? '—') . ' · ' . ($evaluation->queue?->name ?? 'Sin cola')"
    >
        <x-slot:actions>
            <flux:button href="{{ $backUrl }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @if(! $isCalibration)
                @can('create', [App\Modules\QualityModule\Models\Feedback::class, $evaluation])
                    <flux:button href="{{ route('quality.feedback.create', $evaluation->id) }}" variant="subtle" icon="chat-bubble-left-right" wire:navigate>Feedback</flux:button>
                @endcan
            @endif
            @can('review', $evaluation)
                <flux:button wire:click="requestReview" variant="subtle" icon="flag" wire:loading.attr="disabled" wire:target="requestReview">Solicitar revisión</flux:button>
            @endcan
            @can('reopen', $evaluation)
                <flux:button wire:click="reopen" variant="subtle" icon="arrow-path" wire:confirm="¿Reabrir la evaluación para editarla?" wire:loading.attr="disabled" wire:target="reopen">Reabrir</flux:button>
            @endcan
            @if(! $isCalibration && auth()->user()->hasPermissionTo('quality.coaching.manage'))
                <flux:button href="{{ route('quality.coaching.create', ['evaluation' => $evaluation->id]) }}" variant="primary" icon="academic-cap" wire:navigate>Iniciar coaching</flux:button>
            @endif
            @if(! $isCalibration)
                @can('create', App\Modules\QualityModule\Models\CalibrationSession::class)
                    @if($evaluation->evaluation_purpose === App\Modules\QualityModule\Enums\EvaluationPurpose::Operational
                    && $evaluation->call_record_id !== null
                    && $evaluation->form_version_id !== null
                    && $evaluation->sourceCalibrationSessions->whereNotIn('status', ['completed', 'cancelled'])->isEmpty())
                        <flux:button href="{{ route('quality.calibrations.create', ['evaluacion' => $evaluation->id]) }}" variant="subtle" icon="scale" wire:navigate>Calibrar</flux:button>
                    @endif
                @endcan
            @endif
            @can('reports.export')
                <flux:button wire:click="exportPdf" variant="primary" icon="document-arrow-down" wire:loading.attr="disabled" wire:target="exportPdf">Descargar PDF</flux:button>
            @endcan
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif

    @if($isCalibration)
        <flux:callout color="sky" icon="scale">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-sm font-semibold">Resultado individual de calibración</p>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Esta evaluación es independiente y no reemplaza la evaluación operativa del agente.
                        @if($calibrationSession) Sesión {{ $calibrationSession->code }}. @endif
                    </p>
                </div>
                @if($calibrationSession)
                    <flux:button size="sm" variant="subtle" icon="eye" href="{{ route('quality.calibrations.show', $calibrationSession->id) }}" wire:navigate>Ver sesión</flux:button>
                @endif
            </div>
        </flux:callout>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-wfm.kpi label="Score base" :value="$evaluation->score_base ?? '—'" />
        <x-wfm.kpi label="Score final" :value="$evaluation->score_final ?? $evaluation->score ?? '—'" />
        <x-wfm.kpi label="Clasificación" :value="$evaluation->classification ?? '—'" />
        <x-wfm.kpi label="Hallazgos" :value="$evaluation->redFlags->count()" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            @foreach($result['sections'] as $section)
                <x-wfm.section :title="$section['name'] . ($section['score'] !== null ? ' · ' . $section['score'] . '%' : '')">
                    <div class="space-y-2">
                        @foreach($section['criteria'] as $criterion)
                            <div class="flex items-start justify-between gap-3 p-2 rounded bg-wfm-surface">
                                <div class="min-w-0">
                                    <p class="text-xs font-medium">{{ $criterion['text'] }}</p>
                                    <div class="flex flex-wrap gap-2 mt-1">
                                        <flux:badge size="sm" color="zinc">{{ $criterion['code'] }}</flux:badge>
                                        <flux:badge size="sm" color="sky">Peso {{ $criterion['weight'] }}</flux:badge>
                                        <flux:badge size="sm" color="{{ $criterion['answer'] === App\Modules\QualityModule\Enums\EvaluationAnswer::Cumple ? 'green' : ($criterion['answer'] === App\Modules\QualityModule\Enums\EvaluationAnswer::NoAplica ? 'slate' : 'red') }}">
                                            {{ $criterion['answer']?->label() ?? 'Sin responder' }}
                                        </flux:badge>
                                    </div>
                                    @if($criterion['comment'])
                                        <p class="text-xs text-slate-500 mt-1">{{ $criterion['comment'] }}</p>
                                    @endif
                                    @if($criterion['evidence'])
                                        <p class="text-xs text-wfm-operational mt-1 break-all">{{ $criterion['evidence'] }}</p>
                                    @endif
                                </div>
                                <span class="text-sm font-semibold">{{ $criterion['points'] ?? '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-wfm.section>
            @endforeach
        </div>

        <div class="space-y-4">
            <x-wfm.section title="Estado">
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between"><span class="text-slate-500">Evaluación</span><span>{{ $evaluation->status?->label() ?? '—' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Revisión</span><span>{{ $evaluation->review_status?->label() ?? '—' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Feedback</span><span>{{ $evaluation->feedback_status?->label() ?? '—' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Calibración</span><span>{{ $evaluation->calibration_status?->label() ?? '—' }}</span></div>
                    @if($result['min_score'] !== null)
                        <div class="flex justify-between"><span class="text-slate-500">Mínimo aprobatorio</span><span>{{ $result['min_score'] }}</span></div>
                        @if($result['passed'] !== null)
                            <div class="flex justify-between">
                                <span class="text-slate-500">Resultado</span>
                                <flux:badge size="sm" color="{{ $result['passed'] ? 'green' : 'red' }}">
                                    {{ $result['passed'] ? 'Aprobado' : 'No aprobado' }}
                                </flux:badge>
                            </div>
                        @endif
                    @endif
                </div>
            </x-wfm.section>

            <x-wfm.section title="Origen de la interacción">
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between"><span class="text-slate-500">Tipo de origen</span><flux:badge size="sm" color="sky">{{ $result['origin']['source_label'] ?? 'ACD automático' }}</flux:badge></div>
                    <div class="flex justify-between"><span class="text-slate-500">Metadata</span><span>{{ $result['origin']['metadata_source'] ?? 'acd' }}</span></div>
                    @if(! empty($result['origin']['clip_checksum']))
                        <div class="flex justify-between"><span class="text-slate-500">Checksum</span><span class="font-mono">{{ \Illuminate\Support\Str::limit($result['origin']['clip_checksum'], 16) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Archivo OBS</span><span>{{ $result['origin']['source_file'] ?? '—' }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Rango</span><span class="font-mono">{{ $result['origin']['source_range'] ?? '—' }}</span></div>
                    @endif
                </div>
            </x-wfm.section>

            <x-wfm.section title="Hallazgos críticos">
                <div class="space-y-2">
                    @forelse($evaluation->redFlags as $finding)
                        <div class="p-2 rounded bg-red-50 dark:bg-red-950/30">
                            <p class="text-xs font-medium">{{ $finding->redFlagCriteria?->criterio_text }}</p>
                            <p class="text-xs text-red-600 tabular-nums">{{ $finding->impact_type->label() }} · {{ $finding->impact_value }} (aplicado: {{ $finding->penalty_applied }})</p>
                        </div>
                    @empty
                        <flux:text size="xs" class="text-slate-400">Sin hallazgos críticos.</flux:text>
                    @endforelse
                </div>
            </x-wfm.section>

            <x-wfm.section title="Oportunidades de mejora">
                <div class="space-y-1">
                    @forelse($result['opportunities'] as $item)
                        <p class="text-xs">• {{ $item }}</p>
                    @empty
                        <flux:text size="xs" class="text-slate-400">Sin oportunidades registradas.</flux:text>
                    @endforelse
                </div>
            </x-wfm.section>

            <x-wfm.section title="Fortalezas">
                <div class="space-y-1">
                    @forelse($result['strengths'] as $item)
                        <p class="text-xs">• {{ $item }}</p>
                    @empty
                        <flux:text size="xs" class="text-slate-400">Sin fortalezas registradas.</flux:text>
                    @endforelse
                </div>
            </x-wfm.section>

            @if($evaluation->callobs)
                <x-wfm.section title="Observaciones del evaluador">
                    <p class="text-xs">{{ $evaluation->callobs }}</p>
                </x-wfm.section>
            @endif



            <x-wfm.section title="Calibraciones">
                @forelse($evaluation->sourceCalibrationSessions as $calibration)
                    <a href="{{ route('quality.calibrations.show', $calibration->id) }}" wire:navigate class="block text-xs p-2 rounded hover:bg-wfm-surface">
                        <span class="font-medium">{{ $calibration->code }}</span>
                        · {{ $calibration->status->label() }}
                        · {{ $calibration->facilitator?->name ?? '—' }}
                    </a>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin sesiones de calibración.</flux:text>
                @endforelse
            </x-wfm.section>
            <x-wfm.section title="Coaching y mejora">
                @forelse($evaluation->coachingSessions as $session)
                    <a href="{{ route('quality.coaching.show', $session->id) }}" wire:navigate class="block text-xs p-2 rounded hover:bg-wfm-surface">
                        <span class="font-medium">{{ $session->status->label() }}</span>
                        · {{ $session->owner?->name ?? '—' }}
                        · {{ $session->scheduled_at?->format('d/m/Y') ?? $session->created_at?->format('d/m/Y') }}
                    </a>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin sesiones de coaching.</flux:text>
                @endforelse

                @forelse($evaluation->improvementPlans as $plan)
                    <a href="{{ route('quality.coaching.plans.show', $plan->id) }}" wire:navigate class="block text-xs p-2 rounded hover:bg-wfm-surface">
                        Plan: {{ $plan->title }} · {{ $plan->status->label() }}
                    </a>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin planes de mejora.</flux:text>
                @endforelse
            </x-wfm.section>
            <x-wfm.section title="Historial">
                <div class="space-y-2 text-xs">
                    @foreach($evaluation->feedbacks as $feedback)
                        <div class="p-2 rounded bg-wfm-surface">
                            <p>{{ $feedback->obsfeed }}</p>
                            <p class="text-[10px] text-slate-400">{{ $feedback->creator?->name }} · {{ $feedback->created_at?->format('d/m/Y H:i') }}</p>
                        </div>
                    @endforeach
                    @foreach($evaluation->calibrations as $calibration)
                        <div class="p-2 rounded bg-wfm-surface">
                            <p>{{ $calibration->score_anterior }} → {{ $calibration->score_nuevo }}</p>
                            <p class="text-[10px] text-slate-400">{{ $calibration->creator?->name }} · {{ $calibration->created_at?->format('d/m/Y H:i') }}</p>
                        </div>
                    @endforeach
                    @if($evaluation->feedbacks->isEmpty() && $evaluation->calibrations->isEmpty())
                        <flux:text size="xs" class="text-slate-400">Sin eventos posteriores.</flux:text>
                    @endif
                </div>
            </x-wfm.section>
        </div>
    </div>
</div>
