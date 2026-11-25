<div class="space-y-6">
    <x-wfm.page-header title="Seleccionar Interacción" description="Elija una llamada cerrada, de una cola evaluable y con formulario publicado.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.evaluations.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Agente, teléfono o llamada..." class="!w-56" />
                <flux:select wire:model.live="queueFilter" placeholder="Cola" class="!w-48">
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

    <x-wfm.table :headers="[
        ['label' => 'Interacción'],
        ['label' => 'Fecha'],
        ['label' => 'Agente'],
        ['label' => 'Cola'],
        ['label' => 'Canal'],
        ['label' => 'Duración'],
        ['label' => 'Formulario'],
        ['label' => 'Acciones', 'align' => 'end'],
    ]" compact>
        @forelse($calls as $call)
            <flux:table.row :key="$call->id">
                <flux:table.cell class="text-sm font-mono">#{{ $call->id }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->ivr_started_at?->format('d/m/Y H:i') }}</flux:table.cell>
                <flux:table.cell>
                    <div class="text-sm">{{ $call->employee?->full_name }}</div>
                    <div class="text-xs text-slate-400">{{ $call->employee?->employee_number }}</div>
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->queue?->name }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->queue?->channel?->name ?? '—' }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->duration_minutes !== null ? number_format($call->duration_minutes, 1).' min' : '—' }}</flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" color="zinc">{{ $call->quality_form_name ?? '—' }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="text-right">
                    <flux:button
                        wire:click="start({{ $call->id }})"
                        wire:loading.attr="disabled"
                        wire:target="start"
                        size="sm"
                        variant="primary"
                        icon="play"
                    >
                        Evaluar
                    </flux:button>
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="8">
                    <x-wfm.empty icon="phone" message="No hay interacciones elegibles. Verifique que la cola tenga formulario publicado y que la llamada esté cerrada." />
                </flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <div>{{ $calls->links() }}</div>
</div>
