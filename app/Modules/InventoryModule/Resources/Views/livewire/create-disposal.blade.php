<div class="container mx-auto px-4 py-8 max-w-2xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.disposals.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-3xl font-bold text-slate-900">Solicitar baja patrimonial</h1>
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
                @if($asset)
                    <div class="text-sm bg-slate-50 border border-slate-200 rounded p-3 space-y-1">
                        <div><span class="text-slate-500">Estado:</span> {{ $asset->status->label() }} · <span class="text-slate-500">Condición:</span> {{ $asset->condition->label() }}</div>
                        <div><span class="text-slate-500">Unidad:</span> {{ $asset->organizationalUnit->name ?? '—' }} · <span class="text-slate-500">Ubicación:</span> {{ $asset->location->name ?? '—' }}</div>
                    </div>
                @endif
                @if(count($eligibilityIssues) > 0)
                    <div class="text-sm bg-red-50 border border-red-200 rounded p-3 space-y-1 text-red-700">
                        <div class="font-semibold">El bien no es elegible:</div>
                        <ul class="list-disc list-inside">
                            @foreach($eligibilityIssues as $issue)
                                <li>{{ $issue }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="grid grid-cols-2 gap-4">
                    <flux:field>
                        <flux:select wire:model="form.reason" label="Motivo *">
                            <option value="irreparable">Irreparable</option>
                            <option value="obsolete">Obsoleto</option>
                            <option value="surplus">Excedente</option>
                            <option value="lost">Extraviado</option>
                            <option value="stolen">Sustraído</option>
                            <option value="destroyed">Destruido</option>
                            <option value="damaged">Dañado</option>
                            <option value="other">Otro</option>
                        </flux:select>
                        <flux:error name="form.reason" />
                    </flux:field>
                    <flux:field>
                        <flux:select wire:model="form.method" label="Método *">
                            <option value="recycling">Reciclaje</option>
                            <option value="donation">Donación</option>
                            <option value="sale">Venta</option>
                            <option value="destruction">Destrucción</option>
                            <option value="return_to_supplier">Devolución al proveedor</option>
                            <option value="scrapping">Desmantelamiento</option>
                            <option value="not_applicable">No aplica</option>
                        </flux:select>
                        <flux:error name="form.method" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:textarea wire:model="form.justification" label="Justificación * (mínimo 10 caracteres; 20 si es otro motivo)" rows="3" required />
                    <flux:error name="form.justification" />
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
                <flux:link href="{{ route('inventory.disposals.index') }}" variant="ghost">Cancelar</flux:link>
                <flux:button type="submit" variant="primary">Registrar solicitud</flux:button>
            </div>
        </form>
    </div>
</div>
