<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.brands.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Nueva marca</h1>
            </div>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:input wire:model="form.name" label="Nombre *" placeholder="Dell" required />
                    <flux:error name="form.name" />
                </flux:field>
                <flux:field>
                    <flux:textarea wire:model="form.description" label="Descripción" rows="3" />
                    <flux:error name="form.description" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.brands.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </div>
</div>
