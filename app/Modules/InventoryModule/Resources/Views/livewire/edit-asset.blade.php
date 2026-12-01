<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assets.show', $asset) }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">Editar {{ $asset->code }}</h1>
            </div>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <flux:field>
                <flux:select wire:model="form.category_id" label="Categoría *" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </flux:select>
                <flux:error name="form.category_id" />
            </flux:field>
            <flux:field>
                <flux:input wire:model="form.description" label="Descripción *" required />
                <flux:error name="form.description" />
            </flux:field>
            <div class="grid grid-cols-2 gap-4">
                <flux:field>
                    <flux:select wire:model="form.status" label="Estado *">
                        <option value="available">Disponible</option>
                        <option value="assigned">Asignado</option>
                        <option value="in_maintenance">En mantenimiento</option>
                        <option value="damaged">Dañado</option>
                        <option value="lost">Extraviado</option>
                        <option value="retired">Baja</option>
                    </flux:select>
                    <flux:error name="form.status" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="form.condition" label="Condición *">
                        <option value="new">Nuevo</option>
                        <option value="good">Bueno</option>
                        <option value="fair">Regular</option>
                        <option value="poor">Malo</option>
                        <option value="unserviceable">Irrecuperable</option>
                    </flux:select>
                    <flux:error name="form.condition" />
                </flux:field>
            </div>
            <flux:field>
                <flux:textarea wire:model="form.observations" label="Observaciones" rows="3" />
                <flux:error name="form.observations" />
            </flux:field>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.assets.show', $asset) }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Guardar cambios</flux:button>
            </div>
        </form>
    </div>
</div>
