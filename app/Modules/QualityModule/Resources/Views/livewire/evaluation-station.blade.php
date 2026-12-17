@php
    $editable = $evaluation->status->isEditable() && (! $isCalibration || $canSubmitCalibration);
    $call = $evaluation->callRecord;
    $interaction = $evaluation->relationLoaded('interaction') ? $evaluation->interaction : null;
    $originLabel = $interaction?->source_type?->label() ?? 'ACD automático';
    $backUrl = $isCalibration && $calibrationSessionId
        ? route('quality.calibrations.show', $calibrationSessionId)
        : route('quality.evaluations.index');
@endphp

<div class="space-y-6 pb-24">
    <x-wfm.page-header
        :title="($isCalibration ? 'Calibración — ' : 'Estación de Evaluación — ') . ($evaluation->employee?->full_name ?? 'Agente')"
        :description="($isCalibration ? 'Sesión ' . ($calibrationCode ?? '—') . ' · ' : '') . 'Interacción #' . ($evaluation->call_record_id ?? '—') . ' · ' . ($evaluation->queue?->name ?? 'Sin cola')"
    >
        <x-slot:actions>
            <flux:button href="{{ $backUrl }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @if($evaluation->status === App\Modules\QualityModule\Enums\EvaluationStatus::Completed)
                <flux:button href="{{ route('quality.evaluations.result', $evaluation->id) }}" variant="primary" icon="chart-bar" wire:navigate>Ver resultado</flux:button>
            @endif
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif

    @if($isCalibration)
        <flux:callout color="sky" icon="scale">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-sm font-semibold">Evaluación individual de calibración</p>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Sesión {{ $calibrationCode ?? '—' }}. Su evaluación es independiente: no verá respuestas, evidencias, hallazgos ni scores de otros participantes.
                    </p>
                </div>
                @if($calibrationSessionId)
                    <flux:button size="sm" variant="subtle" icon="eye" href="{{ route('quality.calibrations.show', $calibrationSessionId) }}" wire:navigate>Ver sesión</flux:button>
                @endif
            </div>
        </flux:callout>
    @endif

    @if($evaluation->formVersion === null)
        <flux:callout color="red" icon="exclamation-triangle">
            Esta evaluación no tiene una versión de formulario congelada y no puede editarse en la estación.
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="space-y-4">
            <x-wfm.section title="Contexto de la interacción">
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Origen</span>
                        <flux:badge size="sm" color="sky">{{ $originLabel }}</flux:badge>
                    </div>
                    @if($interaction?->manualInteraction)
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Rango OBS</span>
                            <span class="text-right font-mono">{{ $interaction->manualInteraction->source_time_range ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Checksum</span>
                            <span class="text-right font-mono text-xs">{{ \Illuminate\Support\Str::limit($interaction->clip_checksum ?? '', 16) }}</span>
                        </div>
                    @endif
                    @if($isCalibration)
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Sesión</span>
                            <span class="text-right font-medium">{{ $calibrationCode ?? '—' }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Agente</span>
                        <span class="text-right">{{ $evaluation->employee?->full_name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Equipo</span>
                        <span class="text-right">{{ $evaluation->employee?->team?->name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Cola</span>
                        <span class="text-right">{{ $evaluation->queue?->name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Canal</span>
                        <span class="text-right">{{ $evaluation->queue?->channel?->name ?? $call?->queue?->channel?->name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Fecha de llamada</span>
                        <span class="text-right">{{ $evaluation->dtcall?->format('d/m/Y') ?? '—' }} {{ $evaluation->tmcall?->format('H:i') }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Duración</span>
                        <span class="text-right">{{ $call?->duration_minutes !== null ? number_format($call->duration_minutes, 1).' min' : '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Teléfono</span>
                        <span class="text-right">{{ $call?->phone_number ?? '—' }}</span>
                    </div>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Grabación / recurso">
                @if($interaction?->file_id)
                    <flux:text size="xs" class="text-slate-400">
                        Clip QA (FilesystemModule) · {{ $interaction->manualInteraction?->source_file_path ?? 'OBS' }} · {{ $interaction->manualInteraction?->source_time_range ?? '' }}
                    </flux:text>
                @else
                    <flux:text size="xs" class="text-slate-400">
                        No hay una grabación reproducible asociada a esta interacción en el sistema.
                    </flux:text>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Notas del evaluador">
                <flux:textarea wire:model.blur="callobs" rows="4" maxlength="2500" placeholder="Observaciones generales de la evaluación..." :disabled="!$editable" />
            </x-wfm.section>

            <x-wfm.section title="Formulario aplicado">
                <div class="space-y-1 text-xs">
                    <p><span class="text-slate-500">Formulario:</span> {{ $evaluation->formVersion?->form?->name ?? '—' }}</p>
                    <p><span class="text-slate-500">Versión:</span> v{{ $evaluation->formVersion?->version ?? '—' }}</p>
                    <p><span class="text-slate-500">Estado:</span> {{ $evaluation->formVersion?->status->label() ?? '—' }}</p>
                </div>
            </x-wfm.section>
        </div>

        <div class="lg:col-span-2 space-y-4">
            @forelse($sections as $section)
                <flux:card :key="$section->id" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <flux:heading size="md">{{ $section->name }}</flux:heading>
                        <flux:text size="xs" class="text-slate-400">{{ $section->criteria->count() }} criterios</flux:text>
                    </div>

                    <div class="space-y-4">
                        @foreach($section->criteria as $criterion)
                            @php
                                $criteriaVersion = $criterion->criteriaVersion;
                                $answer = $answers[$criterion->criteria_version_id] ?? ['respuesta' => '', 'comentario' => null, 'evidencia' => null];
                            @endphp
                            <div class="p-3 rounded-md bg-slate-50 dark:bg-slate-900 space-y-2" wire:key="{{ $criterion->id }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-medium">{{ $criteriaVersion?->criterio_text }}</p>
                                        <div class="flex flex-wrap gap-2 mt-1">
                                            <flux:badge size="sm" color="zinc">{{ $criteriaVersion?->criteria?->code }}</flux:badge>
                                            <flux:badge size="sm" color="sky">Peso {{ $criterion->effectiveWeight() }}</flux:badge>
                                            @if($criterion->comments_required)
                                                <flux:badge size="sm" color="amber">Comentario obligatorio</flux:badge>
                                            @endif
                                            @if($criterion->evidence_required)
                                                <flux:badge size="sm" color="amber">Evidencia obligatoria</flux:badge>
                                            @endif
                                        </div>
                                    </div>

                                    <flux:select wire:model.live="answers.{{ $criterion->criteria_version_id }}.respuesta" size="sm" class="w-40" :disabled="!$editable">
                                        <option value="">Sin responder</option>
                                        @foreach(App\Modules\QualityModule\Enums\EvaluationAnswer::cases() as $option)
                                            @if($option !== App\Modules\QualityModule\Enums\EvaluationAnswer::NoAplica || $criterion->allow_no_aplica)
                                                <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                            @endif
                                        @endforeach
                                    </flux:select>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    <flux:textarea
                                        wire:model.blur="answers.{{ $criterion->criteria_version_id }}.comentario"
                                        rows="2"
                                        placeholder="{{ $criterion->comments_required ? 'Comentario obligatorio...' : 'Comentario (opcional)...' }}"
                                        :disabled="!$editable"
                                    />
                                    <flux:input
                                        wire:model.blur="answers.{{ $criterion->criteria_version_id }}.evidencia"
                                        placeholder="{{ $criterion->evidence_required ? 'Evidencia obligatoria (ruta o URL)...' : 'Evidencia (opcional)...' }}"
                                        :disabled="!$editable"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </flux:card>
            @empty
                <flux:card>
                    <x-wfm.empty icon="document-text" message="El formulario no tiene secciones configuradas." />
                </flux:card>
            @endforelse

            @if($redFlags->isNotEmpty())
                <flux:card class="space-y-3">
                    <div>
                        <flux:heading size="md">Hallazgos críticos</flux:heading>
                        <flux:text size="xs" class="text-slate-400">Marque las incidencias graves aplicables. El impacto se congela en esta evaluación.</flux:text>
                    </div>

                    <div class="space-y-2">
                        @foreach($redFlags as $formRedFlag)
                            @php $redFlag = $formRedFlag->redFlagCriteria; @endphp
                            @if($redFlag)
                                <label class="flex items-start gap-3 p-2 rounded-md hover:bg-red-50 dark:hover:bg-red-950 cursor-pointer">
                                    <flux:checkbox wire:model.live="selectedRedFlags.{{ $redFlag->id }}" :disabled="!$editable" />
                                    <div class="flex-1">
                                        <p class="text-sm">{{ $redFlag->criterio_text }}</p>
                                        <p class="text-xs text-red-500">{{ $redFlag->impact_type->label() }}: {{ $redFlag->impact_value ?? $redFlag->perdida }}</p>
                                    </div>
                                </label>
                            @endif
                        @endforeach
                    </div>
                </flux:card>
            @endif
        </div>
    </div>

    <div class="fixed bottom-0 left-0 right-0 z-30 border-t border-wfm-hairline bg-white px-4 py-3 lg:left-64">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <div>
                    <p class="type-label-caps text-slate-500">Score actual</p>
                    <p class="text-lg font-bold tabular-nums text-slate-900">{{ $preview?->scoreFinal ?? '—' }}</p>
                </div>
                <div class="min-w-40">
                    <div class="flex justify-between text-xs text-slate-500 tabular-nums">
                        <span>Progreso</span>
                        <span>{{ $answeredCriteria }}/{{ $totalCriteria }}</span>
                    </div>
                    <div class="h-1.5 rounded-full bg-slate-200 mt-1 overflow-hidden">
                        <div class="h-full bg-wfm-operational" style="width: {{ $progress }}%"></div>
                    </div>
                </div>
                @if($preview?->penaltyApplied > 0)
                    <flux:badge size="sm" color="red">Penalización -{{ $preview->penaltyApplied }}</flux:badge>
                @endif
            </div>

            @if($editable)
                <div class="flex items-center gap-2">
                    <flux:button wire:click="saveDraft" variant="subtle" icon="document" wire:loading.attr="disabled" wire:target="saveDraft">Guardar borrador</flux:button>
                    <flux:button
                        wire:click="finalize"
                        variant="primary"
                        icon="check-badge"
                        wire:confirm="{{ $isCalibration ? 'Al finalizar, su evaluación será entregada y no podrá modificarse. ¿Continuar?' : 'Al finalizar, la evaluación pasa a resultado y se notificará al agente. ¿Continuar?' }}"
                        wire:loading.attr="disabled"
                        wire:target="finalize"
                    >{{ $isCalibration ? 'Finalizar y entregar' : 'Finalizar evaluación' }}</flux:button>
                </div>
            @else
                <flux:badge color="slate">{{ $evaluation->status->label() }}</flux:badge>
            @endif
        </div>
    </div>
</div>
