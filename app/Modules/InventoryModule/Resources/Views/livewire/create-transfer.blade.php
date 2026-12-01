<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.transfers.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Solicitar transferencia</h1>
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
                @if($originAsset)
                    <div class="text-sm bg-slate-50 border border-slate-200 rounded p-3 space-y-1">
                        <div><span class="text-slate-500">Origen actual:</span> {{ $originAsset->organizationalUnit->name ?? '—' }} / {{ $originAsset->location->name ?? '—' }}</div>
                        <div><span class="text-slate-500">Estado:</span> {{ $originAsset->status->label() }}</div>
                    </div>
                @endif
                <flux:field>
                    <flux:select wire:model="form.destination_unit_id" label="Unidad destino *" required>
                        <option value="">Selecciona una unidad</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.destination_unit_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="form.destination_location_id" label="Ubicación destino *" required>
                        <option value="">Selecciona una ubicación</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.destination_location_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model.live="form.destination_custodian_type" label="Tipo de custodio destino *">
                        <option value="employee">Empleado</option>
                        <option value="organizational_unit">Unidad organizativa</option>
                    </flux:select>
                    <flux:error name="form.destination_custodian_type" />
                </flux:field>
                @if($form->destination_custodian_type === 'employee')
                    <flux:field>
                        <flux:select wire:model="form.destination_custodian_employee_id" label="Empleado destino *">
                            <option value="">Selecciona un empleado</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->first_name }} {{ $employee->last_name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.destination_custodian_employee_id" />
                    </flux:field>
                @else
                    <flux:field>
                        <flux:select wire:model="form.destination_custodian_unit_id" label="Unidad custodia destino *">
                            <option value="">Selecciona una unidad</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.destination_custodian_unit_id" />
                    </flux:field>
                @endif
                <flux:field>
                    <flux:textarea wire:model="form.reason" label="Motivo *" rows="3" placeholder="Justificación del traslado (mínimo 10 caracteres)" required />
                    <flux:error name="form.reason" />
                </flux:field>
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
                <flux:link href="{{ route('inventory.transfers.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Enviar solicitud</flux:button>
            </div>
        </form>
    </div>
</div>
