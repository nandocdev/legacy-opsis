@php
    $editable = in_array($session->status, [App\Modules\QualityModule\Enums\CoachingStatus::Pending, App\Modules\QualityModule\Enums\CoachingStatus::Scheduled], true);
    $statusColor = match ($session->status->value) {
        'closed' => 'green',
        'cancelled' => 'red',
        'completed' => 'sky',
        'follow_up_pending' => 'amber',
        default => 'zinc',
    };
@endphp

<div class="space-y-6">
    <x-wfm.page-header :title="'Coaching — ' . ($session->employee?->full_name ?? 'Agente')" :description="'Evaluación #' . ($session->evaluation?->call_record_id ?? '—') . ' · ' . ($session->evaluation?->queue?->name ?? 'Sin cola')">
        <x-slot:actions>
            <flux:button href="{{ route('quality.coaching.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @if($editable)
                @can('schedule', $session)
                    <flux:button wire:click="schedule" variant="subtle" icon="calendar" wire:loading.attr="disabled" wire:target="schedule">Programar</flux:button>
                @endcan
                @can('complete', $session)
                    <flux:button wire:click="complete" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="complete">Registrar realización</flux:button>
                @endcan
                @can('cancel', $session)
                    <flux:button wire:click="cancel" variant="danger" icon="x-mark" wire:confirm="¿Cancelar esta sesión?" wire:loading.attr="disabled" wire:target="cancel">Cancelar</flux:button>
                @endcan
            @endif
            @if(in_array($session->status, [App\Modules\QualityModule\Enums\CoachingStatus::Completed, App\Modules\QualityModule\Enums\CoachingStatus::FollowUpPending], true))
                @can('followUp', $session)
                    <flux:button href="{{ route('quality.coaching.follow-up', $session->id) }}" variant="subtle" icon="arrow-path" wire:navigate>Seguimiento</flux:button>
                @endcan
                @can('close', $session)
                    <flux:button wire:click="close" variant="primary" icon="lock-closed" wire:confirm="¿Cerrar la sesión? No debe tener compromisos abiertos." wire:loading.attr="disabled" wire:target="close">Cerrar sesión</flux:button>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <x-wfm.section title="Información general">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                    <div><p class="kpi-label">Agente</p><p>{{ $session->employee?->full_name }}</p></div>
                    <div><p class="kpi-label">Responsable</p><p>{{ $session->owner?->name ?? '—' }}</p></div>
                    <div><p class="kpi-label">Estado</p><flux:badge :color="$statusColor">{{ $session->status->label() }}</flux:badge></div>
                    <div><p class="kpi-label">Programada</p><p>{{ $session->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</p></div>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Evaluación relacionada">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <div>
                        <p class="font-medium">{{ $session->evaluation?->queue?->name }} · {{ $session->evaluation?->dteval?->format('d/m/Y') }}</p>
                        <p class="text-xs text-slate-500">Score final: {{ $session->evaluation?->score_final ?? '—' }}% · Clasificación: {{ $session->evaluation?->classification ?? '—' }}</p>
                    </div>
                    <flux:button size="sm" variant="subtle" icon="eye" href="{{ route('quality.evaluations.result', $session->evaluation_id) }}" wire:navigate>Ver resultado</flux:button>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Contenido de la sesión">
                @if($editable)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <flux:textarea wire:model="strengths" label="Fortalezas" rows="4" />
                        <flux:textarea wire:model="opportunities" label="Oportunidades de mejora" rows="4" />
                        <flux:textarea wire:model="supervisorNotes" label="Observaciones del supervisor" rows="4" />
                        <flux:textarea wire:model="agreements" label="Acuerdos" rows="4" />
                        <flux:input wire:model="followUpAt" type="datetime-local" label="Seguimiento" />
                        <div class="flex items-end gap-2">
                            <flux:switch wire:model="agentAcknowledged" label="Agente conoce los acuerdos" />
                        </div>
                    </div>
                    <div class="flex justify-end mt-3">
                        @can('update', $session)
                            <flux:button wire:click="saveDetails" variant="subtle" icon="document" wire:loading.attr="disabled" wire:target="saveDetails">Guardar acuerdos</flux:button>
                        @endcan
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div><p class="kpi-label">Fortalezas</p><p class="whitespace-pre-line">{{ $session->strengths ?? '—' }}</p></div>
                        <div><p class="kpi-label">Oportunidades</p><p class="whitespace-pre-line">{{ $session->opportunities ?? '—' }}</p></div>
                        <div><p class="kpi-label">Observaciones</p><p class="whitespace-pre-line">{{ $session->supervisor_notes ?? '—' }}</p></div>
                        <div><p class="kpi-label">Acuerdos</p><p class="whitespace-pre-line">{{ $session->agreements ?? '—' }}</p></div>
                    </div>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Hallazgos y criterios relacionados">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div>
                        <p class="font-semibold text-slate-600 mb-1">Hallazgos críticos</p>
                        @forelse($session->redFlags as $redFlag)
                            <p>• {{ $redFlag->criterio_text }}</p>
                        @empty
                            <p class="text-slate-400">Sin hallazgos vinculados.</p>
                        @endforelse
                    </div>
                    <div>
                        <p class="font-semibold text-slate-600 mb-1">Criterios</p>
                        @forelse($session->criteria as $score)
                            <p>• {{ $score->criterio_text }} · {{ $score->respuesta?->label() }}</p>
                        @empty
                            <p class="text-slate-400">Sin criterios vinculados.</p>
                        @endforelse
                    </div>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Compromisos">
                <x-wfm.table :headers="[['label' => 'Compromiso'], ['label' => 'Responsable'], ['label' => 'Vence'], ['label' => 'Estado']]" compact>
                    @forelse($session->commitments as $commitment)
                        <flux:table.row :key="$commitment->id">
                            <flux:table.cell class="text-xs">{{ $commitment->description }}</flux:table.cell>
                            <flux:table.cell class="text-xs">{{ $commitment->owner?->name }}</flux:table.cell>
                            <flux:table.cell class="text-xs">{{ $commitment->due_date?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                @if($commitment->isOverdue())
                                    <flux:badge size="sm" color="red">Vencido</flux:badge>
                                @else
                                    <flux:badge size="sm" color="{{ $commitment->status->value === 'completed' ? 'green' : 'slate' }}">{{ $commitment->status->label() }}</flux:badge>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="4"><x-wfm.empty icon="clipboard-document-check" message="Sin compromisos." /></flux:table.cell></flux:table.row>
                    @endforelse
                </x-wfm.table>

                @if($session->status->isOpen())
                    @can('createCommitment', $session)
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-4">
                            <div class="md:col-span-2"><flux:input wire:model="commitmentDescription" label="Nuevo compromiso" /></div>
                            <flux:select wire:model="commitmentOwnerId" label="Responsable">
                                @foreach($owners as $owner)
                                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                                @endforeach
                            </flux:select>
                            <flux:input wire:model="commitmentDueDate" type="date" label="Vence" />
                        </div>
                        <div class="flex justify-end mt-2">
                            <flux:button wire:click="addCommitment" size="sm" icon="plus" wire:loading.attr="disabled" wire:target="addCommitment">Agregar compromiso</flux:button>
                        </div>
                    @endcan
                @endif
            </x-wfm.section>
        </div>

        <div class="space-y-4">
            <x-wfm.section title="Seguimiento">
                @forelse($session->followUps as $followUp)
                    <div class="p-2 rounded bg-wfm-surface mb-2 last:mb-0">
                        <p class="text-xs">{{ $followUp->progress }}</p>
                        <p class="text-[10px] text-slate-400">{{ $followUp->user?->name }} · {{ $followUp->followed_up_at?->format('d/m/Y H:i') }}</p>
                    </div>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin seguimientos registrados.</flux:text>
                @endforelse
            </x-wfm.section>

            <x-wfm.section title="Planes de mejora">
                @forelse($session->plans as $plan)
                    <a href="{{ route('quality.coaching.plans.show', $plan->id) }}" wire:navigate class="block text-xs p-2 rounded hover:bg-wfm-surface">
                        {{ $plan->title }} · <span class="text-slate-400">{{ $plan->status->label() }}</span>
                    </a>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin planes asociados.</flux:text>
                @endforelse
                @can('create', App\Modules\QualityModule\Models\ImprovementPlan::class)
                    <flux:button href="{{ route('quality.coaching.plans.create', ['employee' => $session->employee_id, 'evaluation' => $session->evaluation_id, 'session' => $session->id]) }}" size="sm" variant="subtle" class="w-full mt-2" icon="arrow-trending-up" wire:navigate>Crear plan</flux:button>
                @endcan
            </x-wfm.section>
        </div>
    </div>
</div>
