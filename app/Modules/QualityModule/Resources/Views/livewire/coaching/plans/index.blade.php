<div class="space-y-6">
    <x-wfm.page-header title="Planes de Mejora" description="Intervenciones estructuradas con objetivo, indicador y seguimiento.">
        <x-slot:actions>
            @can('create', App\Modules\QualityModule\Models\ImprovementPlan::class)
                <flux:button href="{{ route('quality.coaching.plans.create') }}" variant="primary" icon="plus" wire:navigate>Nuevo plan</flux:button>
            @endcan
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Agente, plan, objetivo..." class="!w-56" />
                <flux:select wire:model.live="employeeFilter" placeholder="Agente" class="!w-44">
                    <option value="">Todos</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="ownerFilter" placeholder="Responsable" class="!w-44">
                    <option value="">Todos</option>
                    @foreach($owners as $owner)
                        <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="statusFilter" placeholder="Estado" class="!w-40">
                    <option value="">Todos</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </flux:select>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <flux:checkbox wire:model.live="overdueOnly" />
                    Solo vencidos
                </label>
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    <x-wfm.table :headers="[
        ['label' => 'Agente'],
        ['label' => 'Plan'],
        ['label' => 'Responsable'],
        ['label' => 'Estado'],
        ['label' => 'Vence'],
        ['label' => 'Avance', 'numeric' => true],
        ['label' => 'Acciones', 'numeric' => true],
    ]" compact>
        @forelse($plans as $plan)
            <flux:table.row :key="$plan->id">
                <flux:table.cell class="text-sm">{{ $plan->employee?->full_name }}</flux:table.cell>
                <flux:table.cell>
                    <div class="text-sm">{{ $plan->title }}</div>
                    <div class="text-xs text-slate-400">{{ $plan->indicator }}</div>
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $plan->owner?->name ?? '—' }}</flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" color="{{ $plan->status->value === 'active' ? 'sky' : ($plan->status->value === 'completed' ? 'green' : 'slate') }}">{{ $plan->status->label() }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $plan->due_date?->format('d/m/Y') ?? '—' }}</flux:table.cell>
                <flux:table.cell class="text-right text-xs">
                    {{ $plan->actions_count }} acciones · {{ $plan->verifications_count }} verificaciones
                </flux:table.cell>
                <flux:table.cell class="text-right">
                    <flux:button size="sm" variant="ghost" icon="eye" href="{{ route('quality.coaching.plans.show', $plan->id) }}" wire:navigate />
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="7"><x-wfm.empty icon="arrow-trending-up" message="No hay planes de mejora." /></flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <div>{{ $plans->links() }}</div>
</div>
