<div class="space-y-6">
    <x-wfm.page-header title="Asignación de Evaluadores" description="Teams × período: qué equipos evalúa cada evaluador.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.evaluations.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:select wire:model.live="teamFilter" placeholder="Equipo" class="!w-48">
                    <option value="">Todos</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="evaluatorFilter" placeholder="Evaluador" class="!w-48">
                    <option value="">Todos</option>
                    @foreach($evaluators as $evaluator)
                        <option value="{{ $evaluator->id }}">{{ $evaluator->name }}</option>
                    @endforeach
                </flux:select>
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif

    @if($errorMessage)
        <flux:callout color="red" icon="exclamation-triangle">{{ $errorMessage }}</flux:callout>
    @endif

    <flux:card class="space-y-3">
        <flux:heading size="sm">Nueva asignación (team × período)</flux:heading>
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <flux:select wire:model="formEvaluatorId" label="Evaluador *">
                <option value="">Seleccione</option>
                @foreach($evaluators as $evaluator)
                    <option value="{{ $evaluator->id }}">{{ $evaluator->name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="formTeamId" label="Equipo *">
                <option value="">Seleccione</option>
                @foreach($teams as $team)
                    <option value="{{ $team->id }}">{{ $team->name }}</option>
                @endforeach
            </flux:select>
            <flux:input type="date" wire:model="formPeriodStart" label="Inicio *" />
            <flux:input type="date" wire:model="formPeriodEnd" label="Fin *" />
            <flux:input type="number" wire:model="formTarget" label="Meta" min="0" />
        </div>
        <div class="flex justify-end">
            <flux:button wire:click="save" variant="primary" icon="check" wire:loading.attr="disabled">Guardar asignación</flux:button>
        </div>
    </flux:card>

    <x-wfm.table :headers="[
        ['label' => 'Evaluador'],
        ['label' => 'Equipo'],
        ['label' => 'Período'],
        ['label' => 'Meta'],
        ['label' => 'Estado'],
        ['label' => 'Acciones', 'numeric' => true],
    ]" compact>
        @forelse($assignments as $assignment)
            <flux:table.row :key="$assignment->id">
                <flux:table.cell class="text-sm">{{ $assignment->evaluator?->name ?? '—' }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $assignment->team?->name ?? '—' }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $assignment->period_start?->format('d/m/Y') }} – {{ $assignment->period_end?->format('d/m/Y') }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $assignment->target_evaluations ?? '—' }}</flux:table.cell>
                <flux:table.cell><flux:badge size="sm" color="{{ $assignment->status === App\Modules\QualityModule\Enums\AssignmentStatus::Active ? 'green' : 'zinc' }}">{{ $assignment->status->label() }}</flux:badge></flux:table.cell>
                <flux:table.cell class="text-right">
                    @if($assignment->status === App\Modules\QualityModule\Enums\AssignmentStatus::Active)
                        <flux:button size="sm" variant="ghost" wire:click="close('{{ $assignment->id }}')">Cerrar</flux:button>
                    @endif
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="6"><x-wfm.empty icon="users" message="Sin asignaciones para el filtro actual." /></flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <div>{{ $assignments->links() }}</div>
</div>
