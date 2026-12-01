<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.categories.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">Editar {{ $category->code }}</h1>
            </div>
            <flux:button wire:click="toggle" variant="{{ $category->is_active ? 'danger' : 'primary' }}">
                {{ $category->is_active ? 'Desactivar' : 'Activar' }}
            </flux:button>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:input wire:model="form.code" label="Código *" required />
                    <flux:error name="form.code" />
                </flux:field>
                <flux:field>
                    <flux:input wire:model="form.name" label="Nombre *" required />
                    <flux:error name="form.name" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="form.parent_id" label="Categoría padre">
                        <option value="">Sin padre (raíz)</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.parent_id" />
                </flux:field>
                <flux:field>
                    <flux:textarea wire:model="form.description" label="Descripción" rows="3" />
                    <flux:error name="form.description" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.categories.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Guardar cambios</flux:button>
            </div>
        </form>
    </div>
</div>
