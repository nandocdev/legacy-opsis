@php
    $statusColor = match ($plan->status->value) {
        'active' => 'sky',
        'completed' => 'green',
        'failed' => 'red',
        'cancelled' => 'slate',
        default => 'zinc',
    };
@endphp

<div class="space-y-6">
    <x-wfm.page-header :title="'Plan de Mejora — ' . ($plan->employee?->full_name ?? 'Agente')" :description="$plan->title">
        <x-slot:actions>
            <flux:button href="{{ route('quality.coaching.plans.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @if($plan->status === App\Modules\QualityModule\Enums\ImprovementPlanStatus::Draft)
                @can('activate', $plan)
                    <flux:button wire:click="activate" variant="primary" icon="play" wire:loading.attr="disabled" wire:target="activate">Activar plan</flux:button>
                @endcan
            @endif
            @if($plan->status === App\Modules\QualityModule\Enums\ImprovementPlanStatus::Active)
                @can('complete', $plan)
                    <flux:button wire:click="complete" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="complete">Completar</flux:button>
                @endcan
                @can('fail', $plan)
                    <flux:button wire:click="fail" variant="danger" icon="x-mark" wire:loading.attr="disabled" wire:target="fail">No logrado</flux:button>
                @endcan
            @endif
            @if($plan->status->isOpen())
                @can('cancel', $plan)
                    <flux:button wire:click="cancel" variant="subtle" icon="no-symbol" wire:confirm="¿Cancelar el plan?" wire:loading.attr="disabled" wire:target="cancel">Cancelar</flux:button>
                @endcan
            @endif
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif
    @if($errors->any())
        <flux:callout color="red" icon="exclamation-circle">{{ $errors->first() }}</flux:callout>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-wfm.kpi label="Estado" :value="$plan->status->label()" />
        <x-wfm.kpi label="Evaluaciones" :value="$plan->evaluations->count()" />
        <x-wfm.kpi label="Sesiones" :value="$plan->sessions->count()" />
        <x-wfm.kpi label="Verificaciones" :value="$plan->verifications->count()" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <x-wfm.section title="Objetivo e indicador">
                <div class="space-y-3 text-sm">
                    <div><p class="kpi-label">Problema</p><p class="whitespace-pre-line">{{ $plan->problem }}</p></div>
                    <div><p class="kpi-label">Objetivo</p><p class="whitespace-pre-line">{{ $plan->objective }}</p></div>
                    <div class="grid grid-cols-3 gap-3">
                        <div><p class="kpi-label">Indicador</p><p>{{ $plan->indicator }}</p></div>
                        <div><p class="kpi-label">Inicial</p><p>{{ $plan->initial_value ?? '—' }}</p></div>
                        <div><p class="kpi-label">Meta</p><p>{{ $plan->target_value ?? '—' }}</p></div>
                    </div>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Acciones del plan">
                <div class="space-y-3">
                    @forelse($plan->actions as $action)
                        <div class="p-3 rounded-md bg-slate-50 dark:bg-slate-900 space-y-2" wire:key="{{ $action->id }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm">{{ $action->description }}</p>
                                    <p class="text-xs text-slate-500">{{ $action->owner?->name }} · vence {{ $action->due_date?->format('d/m/Y') ?? '—' }}</p>
                                </div>
                                <flux:badge size="sm" color="{{ $action->status->value === 'completed' ? 'green' : 'slate' }}">{{ $action->status->label() }}</flux:badge>
                            </div>
                            @if($plan->status->isOpen())
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                                    <flux:select wire:model="actionStatus.{{ $action->id }}" label="Estado">
                                        @foreach($actionStatuses as $status)
                                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                        @endforeach
                                    </flux:select>
                                    <div class="md:col-span-2"><flux:input wire:model="actionNotes.{{ $action->id }}" label="Nota" /></div>
                                    <div class="flex items-end"><flux:button size="sm" wire:click="updateActionStatus('{{ $action->id }}')" wire:loading.attr="disabled">Actualizar</flux:button></div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-wfm.empty icon="list-bullet" message="Sin acciones." />
                    @endforelse
                </div>
            </x-wfm.section>

            <x-wfm.section title="Seguimientos del plan">
                @if($plan->status->isOpen())
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                        <div class="md:col-span-2"><flux:textarea wire:model="followUpProgress" label="Avance *" rows="2" /></div>
                        <flux:textarea wire:model="observations" label="Observaciones" rows="2" />
                        <flux:textarea wire:model="evidence" label="Evidencia" rows="2" />
                        <flux:textarea wire:model="nextAction" label="Siguiente acción" rows="2" />
                    </div>
                    <div class="flex justify-end mb-4">
                        @can('recordFollowUp', $plan)
                            <flux:button wire:click="recordFollowUp" size="sm" icon="plus" wire:loading.attr="disabled" wire:target="recordFollowUp">Registrar seguimiento</flux:button>
                        @endcan
                    </div>
                @endif
                @forelse($plan->followUps as $followUp)
                    <div class="p-2 rounded bg-wfm-surface mb-2 last:mb-0">
                        <p class="text-xs">{{ $followUp->progress }}</p>
                        <p class="text-[10px] text-slate-400">{{ $followUp->user?->name }} · {{ $followUp->followed_up_at?->format('d/m/Y H:i') }}</p>
                    </div>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin seguimientos.</flux:text>
                @endforelse
            </x-wfm.section>

            <x-wfm.section title="Verificación de mejora">
                @can('verify', $plan)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                        <flux:select wire:model="verificationResult" label="Resultado *">
                            @foreach($verificationResults as $result)
                                <option value="{{ $result->value }}">{{ $result->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="verificationEvaluationId" label="Evaluación posterior">
                            <option value="">Sin evaluación</option>
                            @foreach($evaluations as $evaluation)
                                <option value="{{ $evaluation->id }}">{{ $evaluation->dteval?->format('d/m/Y') }} · {{ $evaluation->score_final }}%</option>
                            @endforeach
                        </flux:select>
                        <flux:textarea wire:model="verificationEvidence" label="Evidencia" rows="2" />
                        <flux:textarea wire:model="verificationNotes" label="Notas" rows="2" />
                    </div>
                    <div class="flex justify-end mb-4">
                        <flux:button wire:click="verify" size="sm" icon="check-badge" wire:loading.attr="disabled" wire:target="verify">Registrar verificación</flux:button>
                    </div>
                @endcan
                @forelse($plan->verifications as $verification)
                    <div class="p-2 rounded bg-wfm-surface mb-2 last:mb-0">
                        <p class="text-xs font-medium">{{ $verification->result->label() }}</p>
                        @if($verification->notes)<p class="text-xs">{{ $verification->notes }}</p>@endif
                        <p class="text-[10px] text-slate-400">{{ $verification->verifier?->name }} · {{ $verification->verified_at?->format('d/m/Y H:i') }}</p>
                    </div>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin verificaciones.</flux:text>
                @endforelse
            </x-wfm.section>
        </div>

        <div class="space-y-4">
            <x-wfm.section title="Información">
                <div class="space-y-2 text-xs">
                    <p><span class="text-slate-500">Agente:</span> {{ $plan->employee?->full_name }}</p>
                    <p><span class="text-slate-500">Responsable:</span> {{ $plan->owner?->name }}</p>
                    <p><span class="text-slate-500">Inicio:</span> {{ $plan->start_date?->format('d/m/Y') ?? '—' }}</p>
                    <p><span class="text-slate-500">Límite:</span> {{ $plan->due_date?->format('d/m/Y') ?? '—' }}</p>
                    @if($plan->isOverdue())
                        <flux:badge size="sm" color="red">Vencido</flux:badge>
                    @endif
                </div>
            </x-wfm.section>

            <x-wfm.section title="Evaluaciones relacionadas">
                @forelse($plan->evaluations as $evaluation)
                    <a href="{{ route('quality.evaluations.result', $evaluation->id) }}" wire:navigate class="block text-xs p-2 rounded hover:bg-wfm-surface">
                        {{ $evaluation->dteval?->format('d/m/Y') }} · {{ $evaluation->queue?->name }} · {{ $evaluation->score_final }}%
                    </a>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin evaluaciones.</flux:text>
                @endforelse
            </x-wfm.section>

            <x-wfm.section title="Sesiones relacionadas">
                @forelse($plan->sessions as $session)
                    <a href="{{ route('quality.coaching.show', $session->id) }}" wire:navigate class="block text-xs p-2 rounded hover:bg-wfm-surface">
                        {{ $session->created_at?->format('d/m/Y') }} · {{ $session->status->label() }}
                    </a>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin sesiones.</flux:text>
                @endforelse
            </x-wfm.section>

            <x-wfm.section title="Compromisos">
                @forelse($plan->commitments as $commitment)
                    <div class="text-xs p-2 rounded hover:bg-wfm-surface">
                        <p>{{ $commitment->description }}</p>
                        <p class="text-[10px] text-slate-400">{{ $commitment->status->label() }} · {{ $commitment->due_date?->format('d/m/Y') }}</p>
                    </div>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin compromisos.</flux:text>
                @endforelse
            </x-wfm.section>

            @if($plan->result_notes)
                <x-wfm.section title="Resultado final">
                    <p class="text-xs whitespace-pre-line">{{ $plan->result_notes }}</p>
                </x-wfm.section>
            @endif
        </div>
    </div>
</div>
