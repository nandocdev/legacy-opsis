<div class="space-y-6">
    <x-wfm.page-header title="Nuevo Coaching" description="Registre o programe una sesión de mejora desde una evaluación completada.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.coaching.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    @if($errors->any())
        <flux:callout color="red" icon="exclamation-circle">{{ $errors->first() }}</flux:callout>
    @endif

    <flux:card class="space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:select wire:model.live="evaluationId" label="Evaluación completada *">
                <option value="">Seleccione una evaluación</option>
                @foreach($evaluations as $evaluation)
                    <option value="{{ $evaluation->id }}">
                        {{ $evaluation->employee?->full_name }} · {{ $evaluation->queue?->name }} · {{ $evaluation->dteval?->format('d/m/Y') }} · {{ $evaluation->score_final }}%
                    </option>
                @endforeach
            </flux:select>

            <flux:select wire:model="ownerId" label="Responsable *">
                @foreach($owners as $owner)
                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                @endforeach
            </flux:select>

            <flux:input wire:model="scheduledAt" type="datetime-local" label="Fecha programada" />
            <flux:input wire:model="followUpAt" type="datetime-local" label="Fecha de seguimiento" />
        </div>

        <flux:separator text="Contenido de la sesión" />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:textarea wire:model="strengths" label="Fortalezas observadas" rows="4" maxlength="5000" />
            <flux:textarea wire:model="opportunities" label="Oportunidades de mejora" rows="4" maxlength="5000" />
            <flux:textarea wire:model="supervisorNotes" label="Observaciones del supervisor" rows="4" maxlength="5000" />
            <flux:textarea wire:model="agreements" label="Acuerdos alcanzados" rows="4" maxlength="5000" />
        </div>

        @if($selectedEvaluation)
            <flux:separator text="Hallazgos y criterios relacionados" />

            @if($selectedEvaluation->redFlags->isNotEmpty())
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-2">Hallazgos críticos</p>
                    <div class="space-y-1">
                        @foreach($selectedEvaluation->redFlags as $finding)
                            <label class="flex items-center gap-2 text-xs">
                                <flux:checkbox wire:model="selectedRedFlags" value="{{ $finding->red_flag_criteria_id }}" />
                                {{ $finding->redFlagCriteria?->criterio_text }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <p class="text-xs font-semibold text-slate-600 mb-2">Criterios incumplidos o parciales</p>
                <div class="space-y-1 max-h-64 overflow-y-auto pr-1">
                    @foreach($selectedEvaluation->scores as $score)
                        <label class="flex items-start gap-2 text-xs">
                            <flux:checkbox wire:model="selectedScores" value="{{ $score->id }}" />
                            <span>{{ $score->criterio_text }} · {{ $score->respuesta?->label() }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex justify-end gap-2 pt-4 border-t border-wfm-surface-border">
            <flux:button href="{{ route('quality.coaching.index') }}" variant="subtle" wire:navigate>Cancelar</flux:button>
            <flux:button wire:click="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="submit">Crear coaching</flux:button>
        </div>
    </flux:card>
</div>
