<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assets.show', $asset) }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Devolver {{ $asset->code }}</h1>
            </div>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <p class="text-sm text-slate-500">Cierra la custodia vigente. El responsable define el estado resultante tras la inspección; no se automatiza.</p>
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model="form.condition_at_return" label="Condición de retorno *" required>
                        <option value="new">Nuevo</option>
                        <option value="good">Bueno</option>
                        <option value="fair">Regular</option>
                        <option value="poor">Malo</option>
                        <option value="unserviceable">Irrecuperable</option>
                    </flux:select>
                    <flux:error name="form.condition_at_return" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="form.result_status" label="Estado resultante *" required>
                        <option value="available">Disponible</option>
                        <option value="in_maintenance">En mantenimiento</option>
                        <option value="damaged">Dañado</option>
                    </flux:select>
                    <flux:error name="form.result_status" />
                </flux:field>
                <flux:field>
                    <flux:input wire:model="form.end_reason" label="Motivo de cierre" placeholder="Devolución normal, daño reportado, etc." />
                    <flux:error name="form.end_reason" />
                </flux:field>
                <flux:field>
                    <flux:textarea wire:model="form.observations" label="Observaciones" rows="3" />
                    <flux:error name="form.observations" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.assets.show', $asset) }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Registrar devolución</flux:button>
            </div>
        </form>
    </div>
</div>
