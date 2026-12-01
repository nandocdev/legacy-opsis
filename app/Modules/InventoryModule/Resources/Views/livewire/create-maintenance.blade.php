<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.maintenance.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Registrar mantenimiento</h1>
            </div>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model.live="form.asset_id" label="Bien *" required>
                        <option value="">Selecciona un bien</option>
                        @foreach($assets as $asset)
                            <option value="{{ $asset->id }}">{{ $asset->code }} — {{ $asset->description }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.asset_id" />
                </flux:field>
                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:select wire:model="form.maintenance_type" label="Tipo *">
                            <option value="corrective">Correctivo</option>
                            <option value="preventive">Preventivo</option>
                        </flux:select>
                        <flux:error name="form.maintenance_type" />
                    </flux:field>
                    <flux:field>
                        <flux:select wire:model="form.priority" label="Prioridad *">
                            <option value="low">Baja</option>
                            <option value="medium">Media</option>
                            <option value="high">Alta</option>
                            <option value="urgent">Urgente</option>
                        </flux:select>
                        <flux:error name="form.priority" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:textarea wire:model="form.problem_description" label="Descripción del problema *" rows="3" required />
                    <flux:error name="form.problem_description" />
                </flux:field>
                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:input wire:model="form.scheduled_at" type="date" label="Fecha programada" />
                        <flux:error name="form.scheduled_at" />
                    </flux:field>
                    <flux:field>
                        <flux:input wire:model="form.estimated_cost" type="number" step="0.01" min="0" label="Costo estimado" />
                        <flux:error name="form.estimated_cost" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:input wire:model="form.document_file_ids" label="Documentos (IDs de archivo, separados por coma)" placeholder="12, 45" />
                    <flux:error name="form.document_file_ids" />
                </flux:field>
                <flux:field>
                    <flux:textarea wire:model="form.observations" label="Observaciones" rows="2" />
                    <flux:error name="form.observations" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.maintenance.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Registrar solicitud</flux:button>
            </div>
        </form>
    </div>
</div>
