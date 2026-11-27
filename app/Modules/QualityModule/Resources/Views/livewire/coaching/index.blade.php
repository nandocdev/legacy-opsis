@php
    $tabs = [
        'sessions' => 'Sesiones',
        'commitments' => 'Compromisos',
        'plans' => 'Planes de mejora',
    ];
@endphp

<div class="space-y-6">
    <x-wfm.page-header title="Coaching y Mejora Continua" description="Sesiones, compromisos y planes de desarrollo del agente.">
        <x-slot:actions>
            @can('create', App\Modules\QualityModule\Models\ImprovementPlan::class)
                <flux:button href="{{ route('quality.coaching.plans.create') }}" variant="subtle" icon="arrow-trending-up" wire:navigate>Nuevo plan</flux:button>
            @endcan
            @if(auth()->user()->hasPermissionTo('quality.coaching.manage'))
                <flux:button href="{{ route('quality.coaching.create') }}" variant="primary" icon="plus" wire:navigate>Nuevo coaching</flux:button>
            @endif
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Agente, responsable..." class="!w-52" />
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
                <flux:select wire:model.live="teamFilter" placeholder="Equipo" class="!w-40">
                    <option value="">Todos</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                    @endforeach
                </flux:select>
                @if($tab === 'sessions')
                    <flux:select wire:model.live="queueFilter" placeholder="Cola" class="!w-40">
                        <option value="">Todas</option>
                        @foreach($queues as $queue)
                            <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                        @endforeach
                    </flux:select>
                @endif
                <flux:select wire:model.live="statusFilter" placeholder="Estado" class="!w-40">
                    <option value="">Todos</option>
                    @if($tab === 'sessions')
                        @foreach($sessionStatuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    @elseif($tab === 'commitments')
                        @foreach($commitmentStatuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    @else
                        @foreach($planStatuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    @endif
                </flux:select>
                <flux:input type="date" wire:model.live="dateFrom" class="!w-36" />
                <flux:input type="date" wire:model.live="dateTo" class="!w-36" />
                @if($tab !== 'sessions')
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <flux:checkbox wire:model.live="overdueOnly" />
                        Solo vencidos
                    </label>
                @endif
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <x-wfm.kpi label="Pendientes" :value="$counts['pending']" color="warning" />
        <x-wfm.kpi label="Programadas" :value="$counts['scheduled']" color="info" />
        <x-wfm.kpi label="Seguimiento" :value="$counts['follow_up']" color="warning" />
        <x-wfm.kpi label="Compromisos vencidos" :value="$counts['overdue']" color="danger" />
        <x-wfm.kpi label="Planes activos" :value="$counts['active_plans']" color="success" />
    </div>

    <div class="flex gap-2 border-b border-wfm-surface-border" role="tablist" aria-label="Vistas de coaching">
        @foreach($tabs as $key => $label)
            <button
                type="button"
                role="tab"
                aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                wire:click="setTab('{{ $key }}')"
                class="px-3 py-2 text-sm border-b-2 -mb-px focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-wfm-operational {{ $tab === $key ? 'border-wfm-operational text-wfm-operational font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if($tab === 'sessions')
        <x-wfm.table :headers="[
            ['label' => 'Agente'],
            ['label' => 'Responsable'],
            ['label' => 'Estado'],
            ['label' => 'Programada'],
            ['label' => 'Seguimiento'],
            ['label' => 'Compromisos', 'numeric' => true],
            ['label' => 'Acciones', 'numeric' => true],
        ]" compact>
            @forelse($records as $session)
                <flux:table.row :key="$session->id">
                    <flux:table.cell>
                        <div class="text-sm">{{ $session->employee?->full_name }}</div>
                        <div class="text-xs text-slate-400">{{ $session->employee?->team?->name }}</div>
                    </flux:table.cell>
                    <flux:table.cell class="text-sm">{{ $session->owner?->name ?? '—' }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" color="{{ $session->status->value === 'closed' ? 'green' : ($session->status->value === 'cancelled' ? 'red' : 'sky') }}">{{ $session->status->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell class="text-sm">{{ $session->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-sm">{{ $session->follow_up_at?->format('d/m/Y') ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-right">
                        <span class="text-sm font-semibold">{{ $session->open_commitments_count }}</span>
                        <span class="text-xs text-slate-400">/{{ $session->commitments_count }}</span>
                    </flux:table.cell>
                    <flux:table.cell class="text-right">
                        <flux:button size="sm" variant="ghost" icon="eye" href="{{ route('quality.coaching.show', $session->id) }}" wire:navigate />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="7"><x-wfm.empty icon="academic-cap" message="No hay sesiones de coaching." /></flux:table.cell>
                </flux:table.row>
            @endforelse
        </x-wfm.table>
    @elseif($tab === 'commitments')
        <x-wfm.table :headers="[
            ['label' => 'Agente'],
            ['label' => 'Compromiso'],
            ['label' => 'Responsable'],
            ['label' => 'Vence'],
            ['label' => 'Estado'],
            ['label' => 'Acciones', 'numeric' => true],
        ]" compact>
            @forelse($records as $commitment)
                <flux:table.row :key="$commitment->id">
                    <flux:table.cell class="text-sm">{{ $commitment->employee?->full_name }}</flux:table.cell>
                    <flux:table.cell class="text-sm max-w-md truncate">{{ $commitment->description }}</flux:table.cell>
                    <flux:table.cell class="text-sm">{{ $commitment->owner?->name ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-sm">{{ $commitment->due_date?->format('d/m/Y') }}</flux:table.cell>
                    <flux:table.cell>
                        @if($commitment->isOverdue())
                            <flux:badge size="sm" color="red">Vencido</flux:badge>
                        @else
                            <flux:badge size="sm" color="{{ $commitment->status->value === 'completed' ? 'green' : 'slate' }}">{{ $commitment->status->label() }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="text-right">
                        <flux:button size="sm" variant="ghost" icon="eye" href="{{ route('quality.coaching.show', $commitment->coaching_session_id) }}" wire:navigate />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6"><x-wfm.empty icon="clipboard-document-check" message="No hay compromisos." /></flux:table.cell>
                </flux:table.row>
            @endforelse
        </x-wfm.table>
    @else
        <x-wfm.table :headers="[
            ['label' => 'Agente'],
            ['label' => 'Plan'],
            ['label' => 'Responsable'],
            ['label' => 'Estado'],
            ['label' => 'Vence'],
            ['label' => 'Evaluaciones', 'numeric' => true],
            ['label' => 'Acciones', 'numeric' => true],
        ]" compact>
            @forelse($records as $plan)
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
                    <flux:table.cell class="text-right text-sm">{{ $plan->evaluations_count }}</flux:table.cell>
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
    @endif

    <div>{{ $records->links() }}</div>
</div>
