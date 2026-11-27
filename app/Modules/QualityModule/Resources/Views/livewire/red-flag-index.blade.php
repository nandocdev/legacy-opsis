<div class="space-y-6">
    <x-wfm.page-header title="Hallazgos Críticos" description="Catálogo único de hallazgos y reglas de impacto.">
        <x-slot:actions>
            @can('create', App\Modules\QualityModule\Models\RedFlagCriteria::class)
                <flux:button wire:click="openCreate" variant="primary" icon="plus">Nuevo hallazgo</flux:button>
            @endcan
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Buscar hallazgo..." class="!w-64" />
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif

    <x-wfm.table :headers="[
        ['label' => 'Hallazgo'],
        ['label' => 'Impacto'],
        ['label' => 'Valor'],
        ['label' => 'Estado'],
        ['label' => 'Acciones', 'numeric' => true],
    ]" compact>
        @forelse($redFlags as $redFlag)
            <flux:table.row :key="$redFlag->id">
                <flux:table.cell class="text-sm">{{ $redFlag->criterio_text }}</flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" color="red">{{ $redFlag->impact_type->label() }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $redFlag->impact_value ?? $redFlag->perdida }}</flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" color="{{ $redFlag->is_active ? 'green' : 'slate' }}">{{ $redFlag->is_active ? 'Activo' : 'Inactivo' }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="text-right">
                    @can('update', $redFlag)
                        <flux:button size="sm" variant="ghost" icon="pencil" wire:click="openEdit('{{ $redFlag->id }}')" />
                        <flux:button size="sm" variant="ghost" icon="{{ $redFlag->is_active ? 'eye-slash' : 'eye' }}" wire:click="toggle('{{ $redFlag->id }}')" />
                    @endcan
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="5">
                    <x-wfm.empty icon="exclamation-triangle" message="No hay hallazgos críticos registrados." />
                </flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <flux:modal wire:model="showModal" class="md:min-w-[32rem] space-y-4">
        <div>
            <flux:heading size="lg">{{ $editingId ? 'Editar hallazgo' : 'Nuevo hallazgo' }}</flux:heading>
            <flux:subheading>El impacto se congela en cada evaluación al aplicarse.</flux:subheading>
        </div>

        <flux:input wire:model="text" label="Descripción *" maxlength="255" />

        <div class="grid grid-cols-2 gap-4">
            <flux:select wire:model="impactType" label="Tipo de impacto *">
                @foreach($impacts as $impact)
                    <option value="{{ $impact->value }}">{{ $impact->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="impactValue" type="number" min="0" max="100" label="Valor del impacto" />
        </div>

        <flux:input wire:model="penalty" type="number" min="0" max="100" label="Pérdida legada (compatibilidad)" description="Se conserva para el esquema anterior; use el valor de impacto." />

        <flux:switch wire:model="isActive" label="Hallazgo activo" />

        <div class="flex justify-end gap-2 pt-4 border-t border-wfm-surface-border">
            <flux:modal.close>
                <flux:button variant="subtle">Cancelar</flux:button>
            </flux:modal.close>
            <flux:button wire:click="save" variant="primary" wire:loading.attr="disabled" wire:target="save">Guardar</flux:button>
        </div>
    </flux:modal>
</div>
