<div class="space-y-4">
    <x-wfm.page-header :title="$position->name" :description="'Código: '.$position->position_code">
        <x-slot:actions>
            <flux:button href="{{ route('organization.positions.index') }}" variant="ghost" size="sm" icon="arrow-left" wire:navigate>
                Volver
            </flux:button>
            <flux:button href="{{ route('organization.positions.edit', $position) }}" variant="outline" size="sm" icon="pencil-square" wire:navigate>
                Editar
            </flux:button>
            <flux:button wire:click="toggleStatus"
                variant="{{ $position->is_active ? 'danger' : 'primary' }}" size="sm">
                {{ $position->is_active ? 'Desactivar' : 'Activar' }}
            </flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-wfm.section title="Información General">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="type-label-caps text-slate-500">Nombre</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $position->name }}</dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-500">Código</dt>
                        <dd class="mt-1 tabular-nums text-slate-900">{{ $position->position_code }}</dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-500">Departamento</dt>
                        <dd class="mt-1">
                            @if($position->department)
                                <flux:link href="{{ route('organization.departments.show', $position->department) }}"
                                    variant="link" class="text-wfm-operational hover:underline" wire:navigate>
                                    {{ $position->department->name }}
                                </flux:link>
                            @elseif($position->organizationalUnit)
                                <span class="text-slate-900">{{ $position->organizationalUnit->name }}</span>
                            @else
                                <span class="text-slate-500">—</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-500">Dirección</dt>
                        <dd class="mt-1">
                            @if($position->department?->directorate)
                                <flux:link href="{{ route('organization.directorates.show', $position->department->directorate) }}"
                                    variant="link" class="text-wfm-operational hover:underline" wire:navigate>
                                    {{ $position->department->directorate->name }}
                                </flux:link>
                            @else
                                <span class="text-slate-500">—</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-500">Salario</dt>
                        <dd class="mt-1 tabular-nums text-slate-900">{{ $position->salary ? '$ '.number_format((float) $position->salary, 2) : 'No especificado' }}</dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-500">Estado</dt>
                        <dd class="mt-1">
                            <x-wfm.agent-status
                                :status="$position->is_active ? 'available' : 'offline'"
                                :label="$position->is_active ? 'Activa' : 'Inactiva'"
                                size="xs"
                            />
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="type-label-caps text-slate-500">Descripción</dt>
                        <dd class="mt-1 text-slate-700">{{ $position->description ?: 'Sin descripción' }}</dd>
                    </div>
                </dl>
            </x-wfm.section>
        </div>

        <div>
            <x-wfm.section title="Trazabilidad">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="type-label-caps text-slate-500">Fecha de creación</dt>
                        <dd class="mt-1 tabular-nums text-slate-700">{{ $position->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-500">Última actualización</dt>
                        <dd class="mt-1 tabular-nums text-slate-700">{{ $position->updated_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </x-wfm.section>
        </div>
    </div>
</div>
