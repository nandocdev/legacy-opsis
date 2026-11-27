@php
    $statusColors = [
        'draft' => 'zinc',
        'scheduled' => 'sky',
        'in_progress' => 'amber',
        'reviewing' => 'violet',
        'completed' => 'green',
        'cancelled' => 'red',
    ];
@endphp

<div class="space-y-6">
    <x-wfm.page-header title="Calibraciones" description="Consistencia de criterios, evidencias y scoring entre evaluadores.">
        <x-slot:actions>
            @can('create', App\Modules\QualityModule\Models\CalibrationSession::class)
                <flux:button href="{{ route('quality.calibrations.create') }}" variant="primary" icon="plus" wire:navigate>Nueva calibración</flux:button>
            @endcan
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Código, título, agente..." class="!w-56" />
                <flux:select wire:model.live="statusFilter" placeholder="Estado" class="!w-40">
                    <option value="">Todos</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="typeFilter" placeholder="Tipo" class="!w-44">
                    <option value="">Todos</option>
                    @foreach($types as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="facilitatorFilter" placeholder="Facilitador" class="!w-44">
                    <option value="">Todos</option>
                    @foreach($facilitators as $facilitator)
                        <option value="{{ $facilitator->id }}">{{ $facilitator->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="participantFilter" placeholder="Participante" class="!w-44">
                    <option value="">Todos</option>
                    @foreach($participants as $participant)
                        <option value="{{ $participant->id }}">{{ $participant->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="employeeFilter" placeholder="Agente" class="!w-44">
                    <option value="">Todos</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="queueFilter" placeholder="Cola" class="!w-40">
                    <option value="">Todas</option>
                    @foreach($queues as $queue)
                        <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                    @endforeach
                </flux:select>
                <flux:input type="date" wire:model.live="dateFrom" class="!w-36" />
                <flux:input type="date" wire:model.live="dateTo" class="!w-36" />
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <x-wfm.kpi label="Borradores" :value="$counts['draft']" color="zinc" />
        <x-wfm.kpi label="Programadas" :value="$counts['scheduled']" color="info" />
        <x-wfm.kpi label="En ejecución" :value="$counts['in_progress']" color="warning" />
        <x-wfm.kpi label="En revisión" :value="$counts['reviewing']" color="violet" />
        <x-wfm.kpi label="Completadas" :value="$counts['completed']" color="success" />
    </div>

    <x-wfm.table :headers="[
        ['label' => 'Calibración'],
        ['label' => 'Agente / Cola'],
        ['label' => 'Facilitador'],
        ['label' => 'Programada'],
        ['label' => 'Participantes', 'numeric' => true],
        ['label' => 'Estado'],
        ['label' => 'Acciones', 'numeric' => true],
    ]" compact>
        @forelse($sessions as $session)
            <flux:table.row :key="$session->id">
                <flux:table.cell>
                    <div class="text-xs font-semibold text-slate-500">{{ $session->code }}</div>
                    <div class="text-sm font-medium">{{ $session->title }}</div>
                    <div class="text-xs text-slate-400">{{ $session->type->label() }} · {{ $session->formVersion?->form?->name }} v{{ $session->formVersion?->version }}</div>
                </flux:table.cell>
                <flux:table.cell>
                    <div class="text-sm">{{ $session->employee?->full_name ?? '—' }}</div>
                    <div class="text-xs text-slate-400">{{ $session->queue?->name ?? '—' }}</div>
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $session->facilitator?->name ?? '—' }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $session->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</flux:table.cell>
                <flux:table.cell class="text-right">
                    <span class="text-sm font-semibold">{{ $session->submitted_participants_count }}</span>
                    <span class="text-xs text-slate-400">/{{ $session->eligible_participants_count }}</span>
                </flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" :color="$statusColors[$session->status->value] ?? 'zinc'">{{ $session->status->label() }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="text-right">
                    <div class="flex justify-end gap-1">
                        @if(in_array($session->status, [App\Modules\QualityModule\Enums\CalibrationSessionStatus::Reviewing, App\Modules\QualityModule\Enums\CalibrationSessionStatus::Completed], true))
                            @can('compare', $session)
                                <flux:button size="sm" variant="subtle" icon="chart-bar" href="{{ route('quality.calibrations.compare', $session->id) }}" wire:navigate />
                            @endcan
                        @endif
                        <flux:button size="sm" variant="ghost" icon="eye" href="{{ route('quality.calibrations.show', $session->id) }}" wire:navigate />
                    </div>
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="7">
                    <x-wfm.empty icon="scale" message="No hay calibraciones con los filtros aplicados." />
                </flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <div>{{ $sessions->links() }}</div>
</div>
