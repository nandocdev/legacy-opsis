<div class="space-y-6">
    <x-wfm.page-header title="Nueva Calibración" description="Seleccione una evaluación operativa y configure la sesión de consistencia.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.calibrations.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    @if($errors->any())
        <flux:callout color="red" icon="exclamation-circle">{{ $errors->first() }}</flux:callout>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="xl:col-span-2 space-y-4">
            <x-wfm.section title="1. Interacción a calibrar">
                <div class="flex flex-col sm:flex-row gap-2 mb-3">
                    <flux:input wire:model.live.debounce.250ms="search" placeholder="Buscar agente, llamada o cola..." class="flex-1" />
                    <flux:select wire:model.live="queueFilter" placeholder="Cola" class="sm:!w-48">
                        <option value="">Todas las colas</option>
                        @foreach($queues as $queue)
                            <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="max-h-80 overflow-y-auto border border-wfm-surface-border rounded-md">
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 bg-slate-50 dark:bg-slate-900">
                            <tr>
                                <th class="text-left p-2">Interacción</th>
                                <th class="text-left p-2">Agente</th>
                                <th class="text-left p-2">Evaluación</th>
                                <th class="text-right p-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($interactions as $interaction)
                                <tr class="border-t border-wfm-surface-border {{ $sourceEvaluationId === $interaction->id ? 'bg-sky-50 dark:bg-sky-950/30' : '' }}">
                                    <td class="p-2">
                                        <div class="font-medium">#{{ $interaction->call_record_id }} · {{ $interaction->queue?->name }}</div>
                                        <div class="text-slate-400">{{ $interaction->dteval?->format('d/m/Y') }} · {{ $interaction->formVersion?->form?->name }} v{{ $interaction->formVersion?->version }}</div>
                                    </td>
                                    <td class="p-2">
                                        <div>{{ $interaction->employee?->full_name }}</div>
                                        <div class="text-slate-400">{{ $interaction->employee?->team?->name }}</div>
                                    </td>
                                    <td class="p-2">
                                        <div>{{ $interaction->score_final ?? $interaction->score }}%</div>
                                        <div class="text-slate-400">{{ $interaction->classification ?? 'Sin clasificación' }}</div>
                                    </td>
                                    <td class="p-2 text-right">
                                        <flux:button size="sm" variant="{{ $sourceEvaluationId === $interaction->id ? 'primary' : 'subtle' }}" wire:click="selectInteraction('{{ $interaction->id }}')">
                                            {{ $sourceEvaluationId === $interaction->id ? 'Seleccionada' : 'Seleccionar' }}
                                        </flux:button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4"><x-wfm.empty icon="magnifying-glass" message="No hay evaluaciones elegibles. Debe existir una evaluación operativa completada." /></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-2">{{ $interactions->links() }}</div>

                @if($selectedEvaluation)
                    <div class="mt-3 p-3 rounded-md bg-sky-50 dark:bg-sky-950/30">
                        <p class="text-xs font-semibold text-sky-800 dark:text-sky-200">Interacción seleccionada</p>
                        <p class="text-sm">{{ $selectedEvaluation->employee?->full_name }} · {{ $selectedEvaluation->queue?->name }} · {{ $selectedEvaluation->dteval?->format('d/m/Y') }}</p>
                        <p class="text-xs text-slate-500">Score {{ $selectedEvaluation->score_final ?? $selectedEvaluation->score }}% · {{ $selectedEvaluation->formVersion?->form?->name }} v{{ $selectedEvaluation->formVersion?->version }}</p>
                    </div>
                @endif
            </x-wfm.section>

            <x-wfm.section title="2. Datos de la sesión">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <flux:input wire:model="title" label="Título *" maxlength="200" />
                    </div>
                    <flux:select wire:model="type" label="Tipo *">
                        @foreach($types as $typeOption)
                            <option value="{{ $typeOption->value }}">{{ $typeOption->label() }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="facilitatorId" label="Facilitador *">
                        @foreach($facilitators as $facilitator)
                            <option value="{{ $facilitator->id }}">{{ $facilitator->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="scheduledAt" type="datetime-local" label="Fecha programada" help="Si la deja vacía, la sesión queda en borrador." />
                    <flux:input wire:model="scoreThreshold" type="number" min="0" max="100" label="Umbral de diferencia de score" />
                    <div class="md:col-span-2"><flux:textarea wire:model="description" label="Descripción" rows="2" maxlength="5000" /></div>
                    <div class="md:col-span-2"><flux:textarea wire:model="objective" label="Objetivo de la calibración" rows="2" maxlength="5000" /></div>
                </div>
            </x-wfm.section>
        </div>

        <div class="space-y-4">
            <x-wfm.section title="3. Participantes">
                <div class="space-y-3">
                    @foreach($participants as $index => $participant)
                        <div class="p-2 rounded-md bg-slate-50 dark:bg-slate-900 space-y-2" wire:key="participant-{{ $index }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-500">Participante {{ $index + 1 }}</span>
                                @if(count($participants) > 1)
                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeParticipant({{ $index }})" />
                                @endif
                            </div>
                            <flux:select wire:model="participants.{{ $index }}.user_id">
                                <option value="">Seleccione usuario</option>
                                @foreach($participantOptions as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                                @endforeach
                            </flux:select>
                            <flux:select wire:model="participants.{{ $index }}.role">
                                @foreach($roles as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </flux:select>
                            <flux:input wire:model="participants.{{ $index }}.notes" placeholder="Nota opcional" maxlength="1000" />
                        </div>
                    @endforeach

                    <flux:button size="sm" variant="subtle" icon="plus" wire:click="addParticipant">Agregar participante</flux:button>
                </div>

                <p class="text-[11px] text-slate-500 mt-3">
                    Se requieren al menos dos participantes con rol evaluador o facilitador para programar o iniciar.
                </p>
            </x-wfm.section>

            <div class="flex flex-col gap-2">
                <flux:button wire:click="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="submit">Crear calibración</flux:button>
                <flux:button href="{{ route('quality.calibrations.index') }}" variant="subtle" wire:navigate>Cancelar</flux:button>
            </div>
        </div>
    </div>
</div>
