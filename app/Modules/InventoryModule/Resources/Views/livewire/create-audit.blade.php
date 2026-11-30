<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.audits.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Crear auditoría física</h1>
            </div>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:input wire:model="form.name" label="Nombre *" placeholder="Verificación anual 2026" required />
                    <flux:error name="form.name" />
                </flux:field>
                <flux:field>
                    <flux:textarea wire:model="form.description" label="Descripción" rows="2" />
                    <flux:error name="form.description" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model.live="form.scope_type" label="Alcance *">
                        <option value="all">Todos los activos</option>
                        <option value="unit">Unidad organizativa</option>
                        <option value="location">Ubicación física</option>
                        <option value="selection">Selección explícita</option>
                    </flux:select>
                    <flux:error name="form.scope_type" />
                </flux:field>
                @if($form->scope_type === 'unit')
                    <flux:field>
                        <flux:select wire:model="form.scope_unit_id" label="Unidad *">
                            <option value="">Selecciona una unidad</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.scope_unit_id" />
                    </flux:field>
                @endif
                @if($form->scope_type === 'location')
                    <flux:field>
                        <flux:select wire:model="form.scope_location_id" label="Ubicación *">
                            <option value="">Selecciona una ubicación</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.scope_location_id" />
                    </flux:field>
                @endif
                @if($form->scope_type === 'selection')
                    <flux:field>
                        <flux:textarea wire:model="form.asset_codes" label="Códigos patrimoniales (separados por coma o línea) *" rows="3" placeholder="INV-000001, INV-000002" />
                        <flux:error name="form.asset_codes" />
                    </flux:field>
                @endif
                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:input wire:model="form.scheduled_at" type="date" label="Fecha programada" />
                        <flux:error name="form.scheduled_at" />
                    </flux:field>
                    <flux:field>
                        <flux:select wire:model="form.responsible_user_id" label="Responsable *" required>
                            <option value="">Selecciona un responsable</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.responsible_user_id" />
                    </flux:field>
                </div>
            </div>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.audits.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Crear auditoría</flux:button>
            </div>
        </form>
    </div>
</div>
