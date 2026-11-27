@php
    $editable = $formVersion->status->isEditable();
    $publishConfirmation = 'Al publicar, la versión queda inmutable.';
    if ($affectedQueueConfigurations->isNotEmpty()) {
        $publishConfirmation .= ' Se reasignarán ' . $affectedQueueConfigurations->count() . ' configuración(es) de cola a esta versión.';
    }
    $publishConfirmation .= ' ¿Continuar?';
@endphp

<div class="space-y-6">
    <x-wfm.page-header :title="'Editor — ' . $record->name" :description="'Formulario ' . $record->code . ' · versión ' . $formVersion->version">
        <x-slot:actions>
            <flux:button href="{{ route('quality.forms.show', ['form' => $record->id, 'version' => $formVersion->id]) }}" variant="ghost" icon="eye" wire:navigate>Ver detalle</flux:button>
            @if($formVersion->isPublished())
                <flux:button wire:click="newVersion" variant="subtle" icon="document-duplicate">Nueva versión</flux:button>
            @elseif($editable)
                <flux:button wire:click="publish" variant="primary" icon="check-badge" wire:confirm="{{ $publishConfirmation }}" wire:loading.attr="disabled" wire:target="publish">Publicar versión</flux:button>
            @endif
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif
    @if(session('error'))
        <flux:callout color="red" icon="exclamation-circle">{{ session('error') }}</flux:callout>
    @endif

    <div class="flex flex-wrap items-center gap-2">
        <flux:text size="sm" class="text-slate-500">Versiones:</flux:text>
        @foreach($versions as $candidate)
            <flux:button
                href="{{ route('quality.forms.builder', ['form' => $record->id, 'version' => $candidate->id]) }}"
                size="sm"
                variant="{{ $candidate->id === $formVersion->id ? 'filled' : 'subtle' }}"
                wire:navigate
            >
                v{{ $candidate->version }} · {{ $candidate->status->label() }}
            </flux:button>
        @endforeach
    </div>

    @if(!$editable)
        <flux:callout color="amber" icon="lock-closed">
            Esta versión está {{ strtolower($formVersion->status->label()) }} y no puede modificarse. Cree una nueva versión para cambiarla.
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            @forelse($sections as $section)
                <flux:card :key="$section->id" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <flux:heading size="md">{{ $section->name }}</flux:heading>
                            <flux:text size="xs" class="text-slate-400">
                                {{ $section->criteria->count() }} criterios · peso {{ $section->effectiveWeight() }}
                            </flux:text>
                        </div>
                        @if($editable)
                            <flux:button wire:click="editSection('{{ $section->id }}')" size="sm" variant="ghost" icon="pencil">Editar sección</flux:button>
                        @endif
                    </div>

                    <div class="space-y-2">
                        @forelse($section->criteria as $criterion)
                            <div class="flex items-start gap-3 p-3 rounded-md bg-slate-50 dark:bg-slate-900" wire:key="{{ $criterion->id }}">
                                <div class="flex flex-col items-center gap-1">
                                    @if($editable)
                                        <button wire:click="moveCriterion('{{ $criterion->id }}', 'up')" class="text-slate-400 hover:text-slate-700" title="Subir">
                                            <flux:icon name="chevron-up" class="w-3 h-3" />
                                        </button>
                                    @endif
                                    <span class="text-xs font-mono text-slate-400">{{ $criterion->orden }}</span>
                                    @if($editable)
                                        <button wire:click="moveCriterion('{{ $criterion->id }}', 'down')" class="text-slate-400 hover:text-slate-700" title="Bajar">
                                            <flux:icon name="chevron-down" class="w-3 h-3" />
                                        </button>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <flux:text size="sm" class="font-medium">{{ $criterion->criteriaVersion?->criterio_text }}</flux:text>
                                    <div class="flex flex-wrap items-center gap-2 mt-1">
                                        <flux:badge size="sm" color="slate">{{ $criterion->criteriaVersion?->criteria?->code }}</flux:badge>
                                        <flux:badge size="sm" color="sky">Peso {{ $criterion->effectiveWeight() }}</flux:badge>
                                        @if($criterion->comments_required)
                                            <flux:badge size="sm" color="amber">Comentario obligatorio</flux:badge>
                                        @endif
                                        @if($criterion->evidence_required)
                                            <flux:badge size="sm" color="amber">Evidencia obligatoria</flux:badge>
                                        @endif
                                        @unless($criterion->allow_no_aplica)
                                            <flux:badge size="sm" color="red">Sin N/A</flux:badge>
                                        @endunless
                                    </div>
                                </div>

                                @if($editable)
                                    <div class="flex items-center gap-1">
                                        <button wire:click="editCriterion('{{ $criterion->id }}')" class="p-1.5 rounded-md text-slate-400 hover:text-blue-600" title="Editar">
                                            <flux:icon name="pencil" class="w-4 h-4" />
                                        </button>
                                        <button wire:click="removeCriterion('{{ $criterion->id }}')" wire:confirm="¿Remover este criterio de la sección?" class="p-1.5 rounded-md text-slate-400 hover:text-red-600" title="Remover">
                                            <flux:icon name="trash" class="w-4 h-4" />
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <flux:text size="sm" class="text-slate-400">Sección sin criterios.</flux:text>
                        @endforelse
                    </div>
                </flux:card>
            @empty
                <flux:card>
                    <x-wfm.empty icon="rectangle-stack" message="Aún no hay secciones. Cree la primera para agregar criterios." />
                </flux:card>
            @endforelse
        </div>

        <div class="space-y-4">
            @if($editable)
                <flux:card class="space-y-3">
                    <flux:heading size="sm">Nueva sección</flux:heading>
                    <flux:input wire:model="sectionName" placeholder="Nombre de la sección" maxlength="255" />
                    <flux:input wire:model="sectionWeight" type="number" min="1" max="100" label="Peso de sección" placeholder="1" />
                    <flux:button wire:click="addSection" class="w-full" size="sm" icon="plus">Agregar sección</flux:button>
                </flux:card>

                @if($sections->isNotEmpty())
                    <flux:card class="space-y-3">
                        <flux:heading size="sm">Agregar criterio</flux:heading>
                        <flux:select wire:model="newSectionId" placeholder="Sección">
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="newCriteriaVersionId" placeholder="Criterio">
                            @foreach($availableCriteria as $criteria)
                                <option value="{{ $criteria->currentVersion?->id }}">
                                    {{ $criteria->code }} — {{ $criteria->currentVersion?->criterio_text }}
                                </option>
                            @endforeach
                        </flux:select>
                        <flux:button wire:click="addCriterion" class="w-full" size="sm" icon="plus">Agregar criterio</flux:button>
                    </flux:card>
                @endif
            @endif


            @if($editable)
                <flux:card class="space-y-3">
                    <flux:heading size="sm">Hallazgos aplicables</flux:heading>
                    <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        @forelse($availableRedFlags as $redFlag)
                            <label class="flex items-start gap-2 text-xs cursor-pointer">
                                <flux:checkbox wire:model="formRedFlagIds" value="{{ $redFlag->id }}" />
                                <span>{{ $redFlag->criterio_text }}</span>
                            </label>
                        @empty
                            <flux:text size="xs" class="text-slate-400">No hay hallazgos activos.</flux:text>
                        @endforelse
                    </div>
                    <flux:button wire:click="saveRedFlags" size="sm" class="w-full" wire:loading.attr="disabled" wire:target="saveRedFlags">Guardar hallazgos</flux:button>
                </flux:card>
            @endif

            <flux:card class="space-y-3">
                <flux:heading size="sm">Configuración de scoring</flux:heading>
                @if($editable)
                    <flux:input wire:model="minScore" type="number" min="0" max="100" label="Puntaje mínimo aprobatorio" />
                    <flux:input wire:model="partialCreditPercentage" type="number" min="0" max="100" label="Crédito parcial (%)" />
                    <flux:button wire:click="saveScoringConfiguration" size="sm" class="w-full" icon="check" wire:loading.attr="disabled" wire:target="saveScoringConfiguration">Guardar configuración</flux:button>
                @else
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Puntaje mínimo</span>
                        <span>{{ $formVersion->min_score ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Crédito parcial</span>
                        <span>{{ $formVersion->effectivePartialCreditPercentage() }}%</span>
                    </div>
                @endif
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500">Clasificaciones</span>
                    <span>{{ $totalClassifications }}</span>
                </div>
            </flux:card>

            <flux:card class="space-y-3">
                <div class="flex items-center justify-between">
                    <flux:heading size="sm">Clasificaciones</flux:heading>
                    @if($editable)
                        <flux:button wire:click="openClassificationCreate" size="sm" variant="subtle" icon="plus">Agregar</flux:button>
                    @endif
                </div>

                <div class="space-y-1">
                    @forelse($classifications as $classification)
                        <div class="flex items-center justify-between text-xs p-2 rounded bg-wfm-surface">
                            <div class="flex items-center gap-2">
                                <flux:badge size="sm" color="{{ $classification->color ?? 'slate' }}">{{ $classification->label }}</flux:badge>
                                <span class="text-slate-500">{{ $classification->min_score }}–{{ $classification->max_score }}</span>
                            </div>
                            @if($editable)
                                <div class="flex items-center gap-1">
                                    <button wire:click="editClassification('{{ $classification->id }}')" class="p-1 text-slate-400 hover:text-blue-600" title="Editar">
                                        <flux:icon name="pencil" class="w-3.5 h-3.5" />
                                    </button>
                                    <button wire:click="deleteClassification('{{ $classification->id }}')" wire:confirm="¿Eliminar esta clasificación?" class="p-1 text-slate-400 hover:text-red-600" title="Eliminar">
                                        <flux:icon name="trash" class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <flux:text size="xs" class="text-slate-400">Sin clasificaciones configuradas.</flux:text>
                    @endforelse
                </div>

                <flux:separator />
                <div class="space-y-2">
                    <flux:input wire:model.live.debounce.300ms="classificationPreviewScore" type="number" min="0" max="100" label="Vista previa para score" />
                    <flux:text size="xs" class="text-slate-500">
                        Clasificación resultante: <span class="font-medium">{{ $classificationPreview ?? 'Sin clasificación' }}</span>
                    </flux:text>
                </div>
            </flux:card>

            <flux:card class="space-y-2">
                <flux:heading size="sm">Colas asignadas</flux:heading>
                @forelse($queueConfigurations as $configuration)
                    <div class="flex items-center justify-between text-sm">
                        <span>{{ $configuration->queue?->name }}</span>
                        <flux:badge size="sm" color="{{ $configuration->isCurrentlyActive() ? 'green' : 'slate' }}">
                            {{ $configuration->isCurrentlyActive() ? 'Activa' : 'Inactiva' }}
                        </flux:badge>
                    </div>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin colas asignadas a esta versión.</flux:text>
                @endforelse
            </flux:card>
        </div>
    </div>

    <flux:modal wire:model="showCriterionModal" class="md:min-w-[30rem] space-y-4">
        <div>
            <flux:heading size="lg">Configurar criterio</flux:heading>
            <flux:subheading>Ajuste peso, orden y reglas de evidencia.</flux:subheading>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <flux:input wire:model="editWeight" type="number" min="1" max="100" label="Peso *" />
            <flux:input wire:model="editOrden" type="number" min="1" label="Orden *" />
        </div>

        <div class="space-y-2">
            <flux:switch wire:model="editCommentsRequired" label="Comentario obligatorio" />
            <flux:switch wire:model="editEvidenceRequired" label="Evidencia obligatoria" />
            <flux:switch wire:model="editAllowNoAplica" label="Permitir No aplica" />
        </div>

        <div class="flex justify-end gap-2 pt-4 border-t border-wfm-surface-border">
            <flux:modal.close>
                <flux:button variant="subtle">Cancelar</flux:button>
            </flux:modal.close>
            <flux:button wire:click="saveCriterion" variant="primary" wire:loading.attr="disabled" wire:target="saveCriterion">Guardar</flux:button>
        </div>
    </flux:modal>

    <flux:modal wire:model="showSectionModal" class="md:min-w-[28rem] space-y-4">
        <div>
            <flux:heading size="lg">Editar sección</flux:heading>
            <flux:subheading>Defina el nombre y el peso relativo de la sección.</flux:subheading>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <flux:input wire:model="editSectionName" label="Nombre *" maxlength="255" />
            <flux:input wire:model="editSectionWeight" type="number" min="1" max="100" label="Peso" placeholder="1" />
        </div>

        <div class="flex justify-end gap-2 pt-4 border-t border-wfm-surface-border">
            <flux:modal.close>
                <flux:button variant="subtle">Cancelar</flux:button>
            </flux:modal.close>
            <flux:button wire:click="saveSection" variant="primary" wire:loading.attr="disabled" wire:target="saveSection">Guardar</flux:button>
        </div>
    </flux:modal>

    <flux:modal wire:model="showClassificationModal" class="md:min-w-[28rem] space-y-4">
        <div>
            <flux:heading size="lg">{{ $editingClassificationId ? 'Editar clasificación' : 'Nueva clasificación' }}</flux:heading>
            <flux:subheading>Los rangos no pueden solaparse. La cobertura completa es opcional.</flux:subheading>
        </div>

        <flux:input wire:model="classificationLabel" label="Etiqueta *" maxlength="50" />
        <div class="grid grid-cols-2 gap-4">
            <flux:input wire:model="classificationMinScore" type="number" min="0" max="100" label="Score mínimo *" />
            <flux:input wire:model="classificationMaxScore" type="number" min="0" max="100" label="Score máximo *" />
        </div>
        <flux:input wire:model="classificationColor" label="Color" maxlength="20" placeholder="green / amber / red" />

        <div class="flex justify-end gap-2 pt-4 border-t border-wfm-surface-border">
            <flux:modal.close>
                <flux:button variant="subtle">Cancelar</flux:button>
            </flux:modal.close>
            <flux:button wire:click="saveClassification" variant="primary" wire:loading.attr="disabled" wire:target="saveClassification">Guardar</flux:button>
        </div>
    </flux:modal>
</div>
