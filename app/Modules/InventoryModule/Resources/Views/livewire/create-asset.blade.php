<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assets.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Registrar bien</h1>
            </div>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model="form.category_id" label="Categoría *" required>
                        <option value="">Selecciona una categoría</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.category_id" />
                </flux:field>
                <flux:field>
                    <flux:input wire:model="form.description" label="Descripción *" placeholder="Laptop para operaciones" required />
                    <flux:error name="form.description" />
                </flux:field>
                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:select wire:model="form.brand_id" label="Marca">
                            <option value="">Sin marca</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.brand_id" />
                    </flux:field>
                    <flux:field>
                        <flux:input wire:model="form.model" label="Modelo" placeholder="Latitude 5440" />
                        <flux:error name="form.model" />
                    </flux:field>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:input wire:model="form.serial_number" label="Serie" />
                        <flux:error name="form.serial_number" />
                    </flux:field>
                    <flux:field>
                        <flux:input wire:model="form.asset_number" label="Número patrimonial" />
                        <flux:error name="form.asset_number" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:select wire:model="form.organizational_unit_id" label="Unidad organizativa *" required>
                        <option value="">Selecciona una unidad</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.organizational_unit_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="form.location_id" label="Ubicación física *" required>
                        <option value="">Selecciona una ubicación</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.location_id" />
                </flux:field>
                <div class="grid grid-cols-2 gap-4">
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
                    <flux:field>
                        <flux:input wire:model="form.acquisition_value" label="Valor adquisición" type="number" step="0.01" min="0" />
                        <flux:error name="form.acquisition_value" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:textarea wire:model="form.observations" label="Observaciones" rows="3" />
                    <flux:error name="form.observations" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.assets.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Guardar</flux:button>
            </div>
        </form>
    </div>
</div>
