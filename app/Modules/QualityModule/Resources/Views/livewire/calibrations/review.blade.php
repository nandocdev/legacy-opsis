@php
    $isReviewing = $session->status === \App\Modules\QualityModule\Enums\CalibrationSessionStatus::Reviewing;
    $isCompleted = $session->status === \App\Modules\QualityModule\Enums\CalibrationSessionStatus::Completed;
    $snapshot = $isCompleted ? ($result?->snapshot) : $preview;
@endphp

<div class="space-y-6">
    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif
    @if($errors->any())
        <flux:callout color="red" icon="exclamation-circle">{{ $errors->first() }}</flux:callout>
    @endif
    @if($previewError)
        <flux:callout color="amber" icon="exclamation-triangle">{{ $previewError }}</flux:callout>
    @endif

    @if($isReviewing)
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <x-wfm.kpi label="Discrepancias" :value="$counts['discrepancies']" color="warning" />
            <x-wfm.kpi label="Pendientes" :value="$counts['open_discrepancies']" color="info" />
            <x-wfm.kpi label="Resueltas" :value="$counts['resolved_discrepancies']" color="success" />
            <x-wfm.kpi label="Acuerdos" :value="$counts['agreements']" color="violet" />
            <x-wfm.kpi label="Recomendaciones" :value="$counts['recommendations']" color="info" />
        </div>

        <flux:callout color="sky" icon="information-circle">
            La revisión documenta la discusión y el resultado de la calibración. No modifica las evaluaciones individuales ni sus snapshots.
        </flux:callout>

        <x-wfm.section title="Discrepancias">
            @forelse($session->discrepancies as $discrepancy)
                <div wire:key="review-discrepancy-{{ $discrepancy->id }}" class="p-3 rounded-md border border-wfm-surface-border bg-white dark:bg-slate-900 mb-3 last:mb-0">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium">{{ $discrepancy->title }}</p>
                            <p class="text-[10px] text-slate-400">
                                {{ $discrepancy->type->label() }}
                                @if($discrepancy->criteriaVersion?->criteria?->code)
                                    · {{ $discrepancy->criteriaVersion->criteria->code }}
                                @endif
                                @if($criterionSectionMap[$discrepancy->criteria_version_id] ?? null)
                                    · {{ $criterionSectionMap[$discrepancy->criteria_version_id] }}
                                @endif
                                @if($discrepancy->redFlagCriteria)
                                    · {{ $discrepancy->redFlagCriteria->criterio_text }}
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <flux:badge size="sm" color="{{ $discrepancy->status->isFinal() ? ($discrepancy->status->value === 'resolved' ? 'green' : 'red') : 'amber' }}">
                                {{ $discrepancy->status->label() }}
                            </flux:badge>
                            @if($discrepancy->status->value === 'open' && $canDiscuss)
                                <flux:button size="sm" variant="subtle" icon="chat-bubble-left" wire:click="startDiscussion('{{ $discrepancy->id }}')">Iniciar discusión</flux:button>
                            @endif
                        </div>
                    </div>

                    @if($discrepancy->observed_values)
                        <div class="mt-2 flex flex-wrap gap-3 text-xs text-slate-600 dark:text-slate-300">
                            @foreach(data_get($discrepancy->observed_values, 'responses', []) as $response)
                                <span>{{ $response['user_name'] ?? 'Evaluador' }}: {{ $response['answer_label'] ?? ((bool) ($response['selected'] ?? false) ? 'Marcado' : 'No marcado') }} · {{ $response['points'] ?? '—' }} pts</span>
                            @endforeach
                        </div>
                    @endif

                    @if($discrepancy->entries->isNotEmpty())
                        <div class="mt-3 space-y-2">
                            @foreach($discrepancy->entries as $entry)
                                <div class="p-2 rounded bg-slate-50 dark:bg-slate-800 text-xs">
                                    <div class="flex flex-wrap justify-between gap-2 text-[10px] text-slate-400">
                                        <span>{{ $entry->entry_type->label() }} · {{ $entry->author?->name ?? 'Sistema' }}{{ $entry->participant?->user ? ' · '.$entry->participant->user->name : '' }}</span>
                                        <span>{{ $entry->created_at?->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <p class="mt-1 whitespace-pre-line">{{ $entry->body }}</p>
                                    @if(data_get($entry->metadata, 'justification'))
                                        <p class="mt-1 text-slate-500 whitespace-pre-line">Justificación: {{ data_get($entry->metadata, 'justification') }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($discrepancy->status->isFinal())
                        <div class="mt-3 p-2 rounded bg-slate-50 dark:bg-slate-800 text-xs">
                            <p><span class="text-slate-500">Desenlace:</span> {{ $discrepancy->resolution_type?->label() }}</p>
                            <p class="mt-1 whitespace-pre-line">{{ $discrepancy->resolution }}</p>
                            <p class="mt-1 text-slate-500 whitespace-pre-line">Justificación: {{ $discrepancy->resolution_justification }}</p>
                            <p class="mt-1 text-[10px] text-slate-400">Registrado por {{ $discrepancy->resolver?->name ?? '—' }} · {{ $discrepancy->resolved_at?->format('d/m/Y H:i') ?? '—' }}</p>
                        </div>
                    @endif

                    @if($canDiscuss && ! $discrepancy->status->isFinal())
                        <div class="mt-3 grid grid-cols-1 md:grid-cols-6 gap-2 items-end">
                            <flux:select wire:model="discussionTypes.{{ $discrepancy->id }}" label="Tipo" class="md:col-span-1">
                                @foreach($entryTypes as $entryType)
                                    <option value="{{ $entryType->value }}">{{ $entryType->label() }}</option>
                                @endforeach
                            </flux:select>
                            <div class="md:col-span-3">
                                <flux:textarea wire:model="discussionBodies.{{ $discrepancy->id }}" label="Intervención" rows="2" />
                            </div>
                            @if($canResolve)
                                <flux:select wire:model="discussionParticipantIds.{{ $discrepancy->id }}" label="Participante" class="md:col-span-1">
                                    <option value="">Sin asociar</option>
                                    @foreach($participants as $participant)
                                        <option value="{{ $participant->id }}">{{ $participant->user?->name ?? 'Participante' }}</option>
                                    @endforeach
                                </flux:select>
                            @endif
                            <flux:button wire:click="addEntry('{{ $discrepancy->id }}')" size="sm" icon="plus" class="md:col-span-1">Registrar</flux:button>
                        </div>
                    @endif

                    @if($canResolve && ! $discrepancy->status->isFinal())
                        <div class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-2 items-end border-t border-wfm-surface-border pt-3">
                            <flux:select wire:model="resolutionTypes.{{ $discrepancy->id }}" label="Desenlace">
                                @foreach($outcomes as $outcome)
                                    <option value="{{ $outcome->value }}">{{ $outcome->label() }}</option>
                                @endforeach
                            </flux:select>
                            <flux:textarea wire:model="resolutionSummaries.{{ $discrepancy->id }}" label="Decisión" rows="2" />
                            <flux:textarea wire:model="resolutionJustifications.{{ $discrepancy->id }}" label="Justificación" rows="2" />
                            <flux:button wire:click="resolveDiscrepancy('{{ $discrepancy->id }}')" size="sm" variant="primary" icon="check">Resolver</flux:button>
                        </div>
                    @endif
                </div>
            @empty
                <x-wfm.empty icon="check-circle" message="No se detectaron discrepancias en esta sesión." />
            @endforelse
        </x-wfm.section>

        <x-wfm.section title="Acuerdos de calibración">
            @forelse($session->agreements as $agreement)
                <div wire:key="review-agreement-{{ $agreement->id }}" class="p-3 rounded-md border border-wfm-surface-border bg-white dark:bg-slate-900 mb-3 last:mb-0">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium">{{ $agreement->criteriaVersion?->criteria?->code ?? 'Acuerdo general' }}</p>
                            <p class="text-[10px] text-slate-400">{{ $agreement->outcome->label() }} · {{ $agreement->formSection?->name ?? 'Sin sección' }} · {{ $agreement->recorder?->name ?? '—' }} · {{ $agreement->decided_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <flux:badge size="sm" color="violet">{{ $agreement->status->label() }}</flux:badge>
                    </div>
                    <p class="mt-2 text-xs whitespace-pre-line">{{ $agreement->interpretation }}</p>
                    <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Justificación: {{ $agreement->justification }}</p>
                    @if($agreement->agreed_answer)
                        <p class="mt-1 text-xs"><span class="text-slate-500">Respuesta acordada:</span> {{ $agreement->agreed_answer }}</p>
                    @endif
                    @if($agreement->evidence)
                        <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Evidencia: {{ $agreement->evidence }}</p>
                    @endif
                    @if($agreement->observations)
                        <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Observaciones: {{ $agreement->observations }}</p>
                    @endif
                    @if($agreement->stances->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-2 text-[10px]">
                            @foreach($agreement->stances as $stance)
                                <span class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800">{{ $stance->participant?->user?->name ?? 'Participante' }}: {{ $stance->stance->label() }}{{ $stance->justification ? ' · '.$stance->justification : '' }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <flux:text size="xs" class="text-slate-400">No se han registrado acuerdos.</flux:text>
            @endforelse

            @if($session->agreements->isNotEmpty() && $canDiscuss)
                <div class="mt-4 p-3 rounded-md bg-slate-50 dark:bg-slate-900 border-t border-wfm-surface-border">
                    <p class="text-sm font-medium mb-2">Registrar postura individual</p>
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-2 items-end">
                        <flux:select wire:model="stanceAgreementId" label="Acuerdo">
                            @foreach($session->agreements as $agreement)
                                <option value="{{ $agreement->id }}">{{ $agreement->criteriaVersion?->criteria?->code ?? 'Acuerdo' }} · {{ $agreement->outcome->label() }}</option>
                            @endforeach
                        </flux:select>
                        @if($canManageAgreements)
                            <flux:select wire:model="stanceParticipantId" label="Participante">
                                <option value="">Seleccione participante</option>
                                @foreach($participants as $participant)
                                    <option value="{{ $participant->id }}">{{ $participant->user?->name ?? 'Participante' }}</option>
                                @endforeach
                            </flux:select>
                        @else
                            <div>
                                <p class="kpi-label">Participante</p>
                                <p class="text-xs">{{ $participants->firstWhere('id', $myParticipantId)?->user?->name ?? '—' }}</p>
                            </div>
                        @endif
                        <flux:select wire:model="stance" label="Postura">
                            @foreach($stances as $stanceOption)
                                <option value="{{ $stanceOption->value }}">{{ $stanceOption->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="stanceJustification" label="Justificación del desacuerdo" />
                        <flux:button wire:click="recordSelectedStance" size="sm" variant="primary" icon="check">Registrar postura</flux:button>
                    </div>
                </div>
            @endif

            @if($canManageAgreements)
                <div class="mt-4 p-3 rounded-md bg-slate-50 dark:bg-slate-900 border-t border-wfm-surface-border">
                    <p class="text-sm font-medium mb-2">Registrar acuerdo</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <flux:select wire:model="agreementCriteriaVersionId" label="Criterio">
                            <option value="">Acuerdo general</option>
                            @foreach($criteriaOptions as $option)
                                <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="agreementFormSectionId" label="Sección">
                            <option value="">Sin sección</option>
                            @foreach($sectionOptions as $option)
                                <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="agreementOutcome" label="Resultado">
                            @foreach($outcomes as $outcome)
                                <option value="{{ $outcome->value }}">{{ $outcome->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="agreementAgreedAnswer" label="Respuesta acordada">
                            <option value="">No aplica</option>
                            @foreach($answers as $answer)
                                <option value="{{ $answer->value }}">{{ $answer->label() }}</option>
                            @endforeach
                        </flux:select>
                        <div class="md:col-span-3">
                            <flux:textarea wire:model="agreementInterpretation" label="Interpretación acordada" rows="2" />
                        </div>
                        <div class="md:col-span-2">
                            <flux:textarea wire:model="agreementJustification" label="Justificación" rows="2" />
                        </div>
                        <flux:textarea wire:model="agreementEvidence" label="Evidencia de respaldo" rows="2" />
                        <flux:textarea wire:model="agreementObservations" label="Observaciones" rows="2" />
                        <div class="md:col-span-3">
                            <flux:select wire:model="agreementDiscrepancyIds" label="Discrepancias relacionadas" multiple>
                                @foreach($session->discrepancies as $discrepancy)
                                    <option value="{{ $discrepancy->id }}">{{ $discrepancy->title }}</option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="md:col-span-3 flex justify-end">
                            <flux:button wire:click="recordAgreement" size="sm" variant="primary" icon="plus">Registrar acuerdo</flux:button>
                        </div>
                    </div>
                </div>
            @endif
        </x-wfm.section>

        <x-wfm.section title="Recomendaciones">
            @forelse($session->recommendations as $recommendation)
                <div wire:key="review-recommendation-{{ $recommendation->id }}" class="p-3 rounded-md border border-wfm-surface-border bg-white dark:bg-slate-900 mb-3 last:mb-0">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium">{{ $recommendation->title }}</p>
                            <p class="text-[10px] text-slate-400">{{ $recommendation->type->label() }} · {{ $recommendation->priority->label() }} · {{ $recommendation->created_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <flux:badge size="sm" color="{{ $recommendation->status->value === 'open' ? 'amber' : 'slate' }}">{{ $recommendation->status->label() }}</flux:badge>
                    </div>
                    <p class="mt-2 text-xs whitespace-pre-line">{{ $recommendation->description }}</p>
                    @if($recommendation->reason)
                        <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Motivo: {{ $recommendation->reason }}</p>
                    @endif
                    @if($recommendation->followUpUser || $recommendation->follow_up_at)
                        <p class="mt-1 text-[10px] text-slate-400">
                            Seguimiento: {{ $recommendation->followUpUser?->name ?? 'Sin responsable' }}
                            @if($recommendation->follow_up_at)
                                · {{ $recommendation->follow_up_at->format('d/m/Y H:i') }}
                            @endif
                        </p>
                    @endif
                    @if($recommendation->observations)
                        <p class="mt-1 text-xs text-slate-500 whitespace-pre-line">Observaciones: {{ $recommendation->observations }}</p>
                    @endif
                    @if($canManageRecommendations && $recommendation->status->value !== 'addressed' && $recommendation->status->value !== 'dismissed')
                        <flux:button size="sm" variant="subtle" icon="pencil-square" wire:click="editRecommendation('{{ $recommendation->id }}')">Actualizar seguimiento</flux:button>
                    @endif
                </div>
            @empty
                <flux:text size="xs" class="text-slate-400">No se han registrado recomendaciones.</flux:text>
            @endforelse

            @if($canManageRecommendations)
                <div class="mt-4 p-3 rounded-md bg-slate-50 dark:bg-slate-900 border-t border-wfm-surface-border">
                    <p class="text-sm font-medium mb-2">Registrar recomendación</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <flux:select wire:model="recommendationType" label="Tipo">
                            @foreach($recommendationTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="recommendationTitle" label="Título" maxlength="200" />
                        <flux:select wire:model="recommendationPriority" label="Prioridad">
                            @foreach($recommendationPriorities as $priority)
                                <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="recommendationStatus" label="Estado">
                            @foreach($recommendationStatuses as $statusOption)
                                <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                            @endforeach
                        </flux:select>
                        <div class="md:col-span-2">
                            <flux:textarea wire:model="recommendationDescription" label="Descripción" rows="2" />
                        </div>
                        <div class="md:col-span-2">
                            <flux:textarea wire:model="recommendationReason" label="Motivo" rows="2" />
                        </div>
                        <flux:select wire:model="recommendationCriteriaVersionId" label="Criterio">
                            <option value="">Sin criterio</option>
                            @foreach($criteriaOptions as $option)
                                <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="recommendationFollowUpUserId" label="Responsable de seguimiento">
                            <option value="">Sin asignar</option>
                            @foreach($participants as $participant)
                                <option value="{{ $participant->user_id }}">{{ $participant->user?->name ?? 'Participante' }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="recommendationFollowUpAt" type="datetime-local" label="Fecha de seguimiento" />
                        <div class="md:col-span-2">
                            <flux:textarea wire:model="recommendationObservations" label="Observaciones" rows="2" />
                        </div>
                        <div class="md:col-span-2">
                            <flux:select wire:model="recommendationDiscrepancyIds" label="Discrepancias relacionadas" multiple>
                                @foreach($session->discrepancies as $discrepancy)
                                    <option value="{{ $discrepancy->id }}">{{ $discrepancy->title }}</option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="md:col-span-3 flex justify-end">
                            <flux:button wire:click="recordRecommendation" size="sm" variant="primary" icon="plus">Registrar recomendación</flux:button>
                        </div>
                    </div>
                </div>
            @endif

            @if($canManageRecommendations && $updateRecommendationId !== '')
                <div wire:key="review-recommendation-update" class="mt-4 p-3 rounded-md bg-slate-50 dark:bg-slate-900 border-t border-wfm-surface-border">
                    <p class="text-sm font-medium mb-2">Actualizar seguimiento de recomendación</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <flux:select wire:model="updateRecommendationStatus" label="Estado">
                            @foreach($recommendationStatuses as $statusOption)
                                <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="updateRecommendationPriority" label="Prioridad">
                            @foreach($recommendationPriorities as $priority)
                                <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="updateRecommendationFollowUpUserId" label="Responsable de seguimiento">
                            <option value="">Sin asignar</option>
                            @foreach($participants as $participant)
                                <option value="{{ $participant->user_id }}">{{ $participant->user?->name ?? 'Participante' }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="updateRecommendationFollowUpAt" type="datetime-local" label="Fecha de seguimiento" />
                        <div class="md:col-span-2">
                            <flux:textarea wire:model="updateRecommendationObservations" label="Observaciones" rows="2" />
                        </div>
                        <div class="md:col-span-3 flex justify-end">
                            <flux:button wire:click="updateRecommendation" size="sm" variant="primary" icon="check">Guardar seguimiento</flux:button>
                        </div>
                    </div>
                </div>
            @endif
        </x-wfm.section>

        @if($canClose)
            <x-wfm.section title="Resultado y cierre">
                @if($preview)
                    <div class="mb-4">
                        @include('quality::livewire.calibrations.review.result', ['snapshot' => $preview])
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 border-t border-wfm-surface-border pt-4">
                    <div class="md:col-span-3">
                        <flux:textarea wire:model="summary" label="Resumen general" rows="2" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:textarea wire:model="conclusions" label="Conclusiones de la sesión" rows="2" />
                    </div>
                    <flux:input wire:model="consensusScore" type="number" min="0" max="100" label="Puntuación consensuada (opcional)" />
                    <div class="md:col-span-2">
                        <flux:textarea wire:model="consensusJustification" label="Justificación del consenso" rows="2" />
                    </div>
                    <flux:textarea wire:model="facilitatorObservations" label="Observaciones del facilitador" rows="2" />
                    <div class="md:col-span-3">
                        <flux:textarea wire:model="closingNotes" label="Notas de cierre" rows="2" />
                    </div>
                    <div class="md:col-span-3 flex justify-end">
                        <flux:button wire:click="closeSession" variant="primary" icon="lock-closed" wire:confirm="El resultado quedará congelado y la sesión no podrá modificarse por el flujo ordinario. ¿Cerrar calibración?">Cerrar calibración</flux:button>
                    </div>
                </div>
            </x-wfm.section>
        @endif
    @elseif($isCompleted)
        @if($canViewResult && $snapshot)
            <flux:callout color="green" icon="lock-closed">
                Resultado congelado el {{ $result->frozen_at?->format('d/m/Y H:i') }}. Esta sesión ya no admite modificaciones.
            </flux:callout>
            @include('quality::livewire.calibrations.review.result', ['snapshot' => $snapshot])
        @else
            <flux:callout color="amber" icon="lock-closed">
                El resultado de esta calibración está restringido.
            </flux:callout>
        @endif
    @endif
</div>
