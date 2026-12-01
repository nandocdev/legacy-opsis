<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assignments.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Registrar asignación</h1>
            </div>
        </div>
        <form wire:submit="save" class="p-4 space-y-4">
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model.live="form.asset_id" label="Bien disponible *" required>
                        <option value="">Selecciona un bien</option>
                        @foreach($assets as $asset)
                            <option value="{{ $asset->id }}">{{ $asset->code }} — {{ $asset->description }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.asset_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model.live="form.custodian_type" label="Tipo de custodio *">
                        <option value="employee">Empleado</option>
                        <option value="organizational_unit">Unidad organizativa</option>
                    </flux:select>
                    <flux:error name="form.custodian_type" />
                </flux:field>
                @if($form->custodian_type === 'employee')
                    <flux:field>
                        <flux:select wire:model="form.custodian_employee_id" label="Empleado *">
                            <option value="">Selecciona un empleado</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->first_name }} {{ $employee->last_name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.custodian_employee_id" />
                    </flux:field>
                @else
                    <flux:field>
                        <flux:select wire:model="form.custodian_unit_id" label="Unidad custodia *">
                            <option value="">Selecciona una unidad</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.custodian_unit_id" />
                    </flux:field>
                @endif
                <flux:field>
                    <flux:select wire:model="form.organizational_unit_id" label="Unidad organizativa de adscripción *" required>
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
                <flux:field>
                    <flux:textarea wire:model="form.observations" label="Observaciones" rows="3" />
                    <flux:error name="form.observations" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4 pt-8 border-t border-slate-200">
                <flux:link href="{{ route('inventory.assignments.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Confirmar asignación</flux:button>
            </div>
        </form>
    </div>
</div>
