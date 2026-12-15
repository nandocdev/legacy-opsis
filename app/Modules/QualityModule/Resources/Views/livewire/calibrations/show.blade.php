@php
    $editable = $session->status->isEditable();
    $statusColors = [
        'draft' => 'zinc',
        'scheduled' => 'sky',
        'in_progress' => 'amber',
        'reviewing' => 'violet',
        'completed' => 'green',
        'cancelled' => 'red',
    ];
    $submitted = $session->participants->where('status', \App\Modules\QualityModule\Enums\CalibrationParticipantStatus::Submitted)->count();
    $eligible = $session->participants->filter(fn ($participant) => $participant->role->canEvaluate() && $participant->status->isActive())->count();
@endphp

<div class="space-y-6">
    <x-wfm.page-header :title="$session->title" :description="$session->code . ' · ' . $session->type->label()">
        <x-slot:actions>
            <flux:button href="{{ route('quality.calibrations.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @if($editable)
                @can('update', $session)
                    <flux:button wire:click="saveDetails" variant="subtle" icon="document" wire:loading.attr="disabled" wire:target="saveDetails">Guardar</flux:button>
                @endcan
                @can('schedule', $session)
                    <flux:button wire:click="schedule" variant="subtle" icon="calendar" wire:loading.attr="disabled" wire:target="schedule">Programar</flux:button>
                @endcan
                @can('start', $session)
                    <flux:button wire:click="start" variant="primary" icon="play" wire:confirm="¿Iniciar la calibración? Los participantes podrán evaluar." wire:loading.attr="disabled" wire:target="start">Iniciar</flux:button>
                @endcan
            @endif
            @if($session->status === \App\Modules\QualityModule\Enums\CalibrationSessionStatus::InProgress && $readiness['ready'])
                @can('transitionToReviewing', $session)
                    <flux:button wire:click="enableComparison" variant="primary" icon="chart-bar" wire:confirm="Se habilitará la comparación y la sesión pasará a revisión. ¿Continuar?" wire:loading.attr="disabled" wire:target="enableComparison">Habilitar comparación</flux:button>
                @endcan
            @endif
            @if(in_array($session->status, [\App\Modules\QualityModule\Enums\CalibrationSessionStatus::Reviewing, \App\Modules\QualityModule\Enums\CalibrationSessionStatus::Completed], true))
                @can('compare', $session)
                    <flux:button href="{{ route('quality.calibrations.compare', $session->id) }}" variant="primary" icon="chart-bar" wire:navigate>Ver comparación</flux:button>
                @endcan
            @endif
            @can('cancel', $session)
                <flux:button wire:click="cancel" variant="danger" icon="x-mark" wire:confirm="¿Cancelar esta calibración?" wire:loading.attr="disabled" wire:target="cancel">Cancelar</flux:button>
            @endcan
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif
    @if($errors->any())
        <flux:callout color="red" icon="exclamation-circle">{{ $errors->first() }}</flux:callout>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-wfm.kpi label="Estado" :value="$session->status->label()" />
        <x-wfm.kpi label="Participantes entregados" :value="$submitted . ' / ' . $eligible" />
        <x-wfm.kpi label="Umbral de score" :value="$session->score_threshold . ' pts'" />
        <x-wfm.kpi label="Formulario" :value="'v' . ($session->formVersion?->version ?? '—')" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="xl:col-span-2 space-y-4">
            <x-wfm.section title="Información de la sesión">
                @if($editable)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="md:col-span-2"><flux:input wire:model="title" label="Título" maxlength="200" /></div>
                        <flux:select wire:model="type" label="Tipo">
                            @foreach($types as $typeOption)
                                <option value="{{ $typeOption->value }}">{{ $typeOption->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="facilitatorId" label="Facilitador">
                            @foreach($facilitators as $facilitator)
                                <option value="{{ $facilitator->id }}">{{ $facilitator->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="scoreThreshold" type="number" min="0" max="100" label="Umbral de diferencia" />
                        <flux:input wire:model="scheduledAt" type="datetime-local" label="Programada" help="Use el botón Programar para guardar la fecha." />
                        <div class="md:col-span-2"><flux:textarea wire:model="description" label="Descripción" rows="2" /></div>
                        <div class="md:col-span-2"><flux:textarea wire:model="objective" label="Objetivo" rows="2" /></div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <div><p class="kpi-label">Facilitador</p><p>{{ $session->facilitator?->name ?? '—' }}</p></div>
                        <div><p class="kpi-label">Creada por</p><p>{{ $session->creator?->name ?? '—' }}</p></div>
                        <div><p class="kpi-label">Programada</p><p>{{ $session->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</p></div>
                        <div><p class="kpi-label">Iniciada</p><p>{{ $session->started_at?->format('d/m/Y H:i') ?? '—' }}</p></div>
                        <div class="md:col-span-2"><p class="kpi-label">Descripción</p><p class="whitespace-pre-line">{{ $session->description ?? '—' }}</p></div>
                        <div class="md:col-span-2"><p class="kpi-label">Objetivo</p><p class="whitespace-pre-line">{{ $session->objective ?? '—' }}</p></div>
                    </div>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Interacción y evaluación de origen">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="text-sm">
                        <p class="font-medium">{{ $session->employee?->full_name }} · {{ $session->queue?->name }}</p>
                        <p class="text-xs text-slate-500">
                            Interacción #{{ $session->interaction_id ?? $session->call_record_id }} ·
                            {{ $session->employee?->team?->name ?? 'Sin equipo' }} ·
                            {{ $session->formVersion?->form?->name }} v{{ $session->formVersion?->version }}
                        </p>
                        @if($session->interaction)
                            <p class="mt-1"><flux:badge size="sm" color="sky">{{ $session->interaction->source_type->label() }}</flux:badge></p>
                        @endif
                    </div>
                    <flux:button size="sm" variant="subtle" icon="eye" href="{{ route('quality.evaluations.result', $session->source_evaluation_id) }}" wire:navigate>Ver evaluación original</flux:button>
                </div>
                <div class="mt-3 p-3 rounded-md bg-slate-50 dark:bg-slate-900 text-xs">
                    <p><span class="text-slate-500">Score original:</span> {{ $session->sourceEvaluation?->score_final ?? $session->sourceEvaluation?->score }}%</p>
                    <p><span class="text-slate-500">Clasificación:</span> {{ $session->sourceEvaluation?->classification ?? '—' }}</p>
                    <p><span class="text-slate-500">Evaluador:</span> {{ $session->sourceEvaluation?->evaluator?->name ?? '—' }}</p>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Participantes">
                <x-wfm.table :headers="[
                    ['label' => 'Participante'],
                    ['label' => 'Rol'],
                    ['label' => 'Estado'],
                    ['label' => 'Nota'],
                    ['label' => 'Acciones', 'numeric' => true],
                ]" compact>
                    @forelse($session->participants as $participant)
                        <flux:table.row :key="$participant->id">
                            <flux:table.cell>
                                <div class="text-sm">{{ $participant->user?->name }}</div>
                                <div class="text-xs text-slate-400">{{ $participant->user?->email }}</div>
                            </flux:table.cell>
                            <flux:table.cell>
                                @if($editable && $participant->status === \App\Modules\QualityModule\Enums\CalibrationParticipantStatus::Assigned)
                                    <flux:select wire:model="participantRoles.{{ $participant->id }}" class="!w-36">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                        @endforeach
                                    </flux:select>
                                @else
                                    <span class="text-xs">{{ $participant->role->label() }}</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="{{ $participant->status->value === 'submitted' ? 'green' : ($participant->status->value === 'withdrawn' ? 'red' : 'zinc') }}">
                                    {{ $participant->status->label() }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                @if($editable && $participant->status === \App\Modules\QualityModule\Enums\CalibrationParticipantStatus::Assigned)
                                    <flux:input wire:model="participantNotesByParticipant.{{ $participant->id }}" class="!w-48" placeholder="Nota" />
                                @else
                                    <span class="text-xs text-slate-500">{{ $participant->notes ?? '—' }}</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                <div class="flex justify-end gap-1">
                                    @if($session->status === \App\Modules\QualityModule\Enums\CalibrationSessionStatus::InProgress
                                        && $participant->user_id === auth()->id()
                                        && $participant->role->canEvaluate()
                                        && $participant->status === \App\Modules\QualityModule\Enums\CalibrationParticipantStatus::Assigned)
                                        @if($participant->evaluation_id === null)
                                            <flux:button size="sm" variant="primary" icon="play" href="{{ route('quality.calibrations.evaluate', $session->id) }}" wire:navigate>Evaluar</flux:button>
                                        @elseif($participant->evaluation?->status?->isEditable())
                                            <flux:button size="sm" variant="primary" icon="play" href="{{ route('quality.evaluations.show', $participant->evaluation_id) }}" wire:navigate>Continuar</flux:button>
                                        @endif
                                    @endif
                                    @if(in_array($session->status, [\App\Modules\QualityModule\Enums\CalibrationSessionStatus::InProgress, \App\Modules\QualityModule\Enums\CalibrationSessionStatus::Reviewing, \App\Modules\QualityModule\Enums\CalibrationSessionStatus::Completed], true)
                                        && $participant->user_id === auth()->id()
                                        && $participant->status === \App\Modules\QualityModule\Enums\CalibrationParticipantStatus::Submitted
                                        && $participant->evaluation_id !== null)
                                        <flux:button size="sm" variant="subtle" icon="eye" href="{{ route('quality.evaluations.result', $participant->evaluation_id) }}" wire:navigate>Mi evaluación</flux:button>
                                    @endif
                                    @if($editable && $participant->status === \App\Modules\QualityModule\Enums\CalibrationParticipantStatus::Assigned)
                                        @can('updateParticipant', $session)
                                            <flux:button size="sm" variant="ghost" icon="check" wire:click="updateParticipant('{{ $participant->id }}')" />
                                        @endcan
                                    @endif
                                    @can('withdraw', $participant)
                                        <flux:button size="sm" variant="ghost" icon="arrow-right-start-on-rectangle" wire:click="withdrawParticipant('{{ $participant->id }}')" />
                                    @endcan
                                    @if($editable && $participant->evaluation_id === null)
                                        @can('removeParticipant', $session)
                                            <flux:button size="sm" variant="ghost" icon="trash" wire:confirm="¿Eliminar al participante?" wire:click="removeParticipant('{{ $participant->id }}')" />
                                        @endcan
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="5"><x-wfm.empty icon="user-group" message="Sin participantes." /></flux:table.cell></flux:table.row>
                    @endforelse
                </x-wfm.table>

                @if($editable)
                    @can('addParticipant', $session)
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-4">
                            <flux:select wire:model="participantUserId" label="Usuario">
                                <option value="">Seleccione usuario</option>
                                @foreach($participantOptions as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                                @endforeach
                            </flux:select>
                            <flux:select wire:model="participantRole" label="Rol">
                                @foreach($roles as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </flux:select>
                            <flux:input wire:model="participantNotes" label="Nota" />
                            <div class="flex items-end">
                                <flux:button wire:click="addParticipant" size="sm" icon="plus" wire:loading.attr="disabled" wire:target="addParticipant">Agregar</flux:button>
                            </div>
                        </div>
                    @endcan
                @endif
            </x-wfm.section>
        </div>

        <div class="space-y-4">
            <x-wfm.section title="Progreso">
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between"><span class="text-slate-500">Participantes elegibles</span><span class="font-semibold">{{ $readiness['required'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Entregados</span><span class="font-semibold">{{ $readiness['submitted'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Pendientes</span><span class="font-semibold">{{ $readiness['pending'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Estado</span><flux:badge size="sm" :color="$statusColors[$session->status->value] ?? 'zinc'">{{ $session->status->label() }}</flux:badge></div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">Comparación</span>
                        @if($readiness['ready'])
                            <flux:badge size="sm" color="green">Lista</flux:badge>
                        @else
                            <flux:badge size="sm" color="amber">Pendiente</flux:badge>
                        @endif
                    </div>
                </div>
                @if($readiness['invalid'] !== [])
                    <flux:callout color="red" icon="exclamation-triangle" class="mt-3">
                        Hay {{ count($readiness['invalid']) }} entrega(s) con asociación inválida.
                    </flux:callout>
                @endif
                @if($session->started_at)
                    <p class="text-[11px] text-slate-400 mt-3">Iniciada {{ $session->started_at->format('d/m/Y H:i') }}</p>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Comparación">
                <div class="space-y-2 text-xs text-slate-500">
                    @if($session->status === \App\Modules\QualityModule\Enums\CalibrationSessionStatus::InProgress)
                        <p>La comparación se habilita cuando todos los evaluadores requeridos hayan entregado.</p>
                    @elseif($session->status === \App\Modules\QualityModule\Enums\CalibrationSessionStatus::Reviewing)
                        <p>La comparación está habilitada. Revise puntuaciones, criterios y discrepancias.</p>
                    @else
                        <p>La sesión está cerrada. El resultado congelado está disponible en la revisión.</p>
                    @endif
                </div>
            </x-wfm.section>

            <x-wfm.section title="Historial">
                <div class="space-y-1 text-xs">
                    <p><span class="text-slate-500">Creada:</span> {{ $session->created_at?->format('d/m/Y H:i') }}</p>
                    <p><span class="text-slate-500">Programada:</span> {{ $session->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</p>
                    <p><span class="text-slate-500">Iniciada:</span> {{ $session->started_at?->format('d/m/Y H:i') ?? '—' }}</p>
                    <p><span class="text-slate-500">Cancelada:</span> {{ $session->cancelled_at?->format('d/m/Y H:i') ?? '—' }}</p>
                </div>
            </x-wfm.section>
        </div>
    </div>

    @if(in_array($session->status, [\App\Modules\QualityModule\Enums\CalibrationSessionStatus::Reviewing, \App\Modules\QualityModule\Enums\CalibrationSessionStatus::Completed], true))
        <livewire:quality.calibration-review :session="$session" :key="'calibration-review-'.$session->id.'-'.$session->status->value" />
    @endif
</div>
