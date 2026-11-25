<div class="space-y-6">
    <x-wfm.page-header title="Nuevo Plan de Mejora" description="Intervención estructurada para oportunidades recurrentes o resultados deficientes.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.coaching.plans.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    @if($errors->any())
        <flux:callout color="red" icon="exclamation-circle">{{ $errors->first() }}</flux:callout>
    @endif

    <flux:card class="space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:select wire:model.live="employeeId" label="Agente *">
                <option value="">Seleccione un agente</option>
                @foreach($employees as $employee)
                    <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="ownerId" label="Responsable *">
                @foreach($owners as $owner)
                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="title" label="Título *" maxlength="255" />
            <flux:input wire:model="indicator" label="Indicador medible *" maxlength="255" />
            <flux:input wire:model="startDate" type="date" label="Inicio *" />
            <flux:input wire:model="dueDate" type="date" label="Fecha límite *" />
            <flux:input wire:model="initialValue" label="Valor inicial" maxlength="100" />
            <flux:input wire:model="targetValue" label="Meta esperada" maxlength="100" />
        </div>

        <flux:textarea wire:model="problem" label="Problema identificado *" rows="3" />
        <flux:textarea wire:model="objective" label="Objetivo de mejora *" rows="3" />

        <flux:separator text="Evaluaciones y sesiones relacionadas" />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:select wire:model="evaluationIds" label="Evaluaciones" multiple>
                @foreach($evaluations as $evaluation)
                    <option value="{{ $evaluation->id }}">{{ $evaluation->dteval?->format('d/m/Y') }} · {{ $evaluation->queue?->name }} · {{ $evaluation->score_final }}%</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="sessionIds" label="Sesiones de coaching" multiple>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}">{{ $session->created_at?->format('d/m/Y') }} · {{ $session->status->label() }}</option>
                @endforeach
            </flux:select>
        </div>

        <flux:separator text="Acciones del plan" />

        <div class="space-y-3">
            @foreach($actions as $index => $action)
                <div class="p-3 rounded-md bg-slate-50 dark:bg-slate-900 space-y-2" wire:key="plan-action-{{ $index }}">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                        <div class="md:col-span-2">
                            <flux:input wire:model="actions.{{ $index }}.description" label="Acción *" />
                        </div>
                        <flux:select wire:model="actions.{{ $index }}.owner_id" label="Responsable *">
                            @foreach($owners as $owner)
                                <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="actions.{{ $index }}.due_date" type="date" label="Vence" />
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="flex-1"><flux:input wire:model="actions.{{ $index }}.notes" label="Notas" /></div>
                        @if(count($actions) > 1)
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeAction({{ $index }})" />
                        @endif
                    </div>
                </div>
            @endforeach
            <flux:button size="sm" variant="subtle" icon="plus" wire:click="addAction">Agregar acción</flux:button>
        </div>

        <div class="flex justify-end gap-2 pt-4 border-t border-wfm-surface-border">
            <flux:button href="{{ route('quality.coaching.plans.index') }}" variant="subtle" wire:navigate>Cancelar</flux:button>
            <flux:button wire:click="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="submit">Crear plan</flux:button>
        </div>
    </flux:card>
</div>
