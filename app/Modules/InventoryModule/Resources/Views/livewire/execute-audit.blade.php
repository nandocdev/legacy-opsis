<div class="container mx-auto px-4 py-8 max-w-4xl space-y-4">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.audits.show', $audit) }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">Ejecución — {{ $audit->audit_number }}</h1>
            </div>
            <flux:select wire:model.live="filter" label="">
                <option value="pending">Pendientes</option>
                <option value="all">Todos</option>
                <option value="discrepancies">Discrepancias</option>
            </flux:select>
        </div>
        <div class="p-4">
            <flux:input wire:model.live="search" label="Buscar" placeholder="Código, serie o descripción" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Esperado</th>
                        <th class="px-4 py-2">Serie esp.</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr class="border-t border-slate-100" wire:key="exec-{{ $item->id }}">
                            <td class="px-4 py-2 font-mono">{{ $item->expected_code ?? $item->observed_code ?? '—' }}</td>
                            <td class="px-4 py-2 font-mono">{{ $item->expected_serial_number ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $item->result }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:button wire:click="openVerify({{ $item->id }})" variant="ghost" size="sm">Verificar</flux:button>
                            </td>
                        </tr>
                        @if($verifyingItemId === $item->id)
                            <tr class="border-t border-slate-100 bg-slate-50">
                                <td colspan="4" class="px-4 py-3 space-y-2">
                                    <div class="grid grid-cols-2 gap-2">
                                        <flux:field>
                                            <flux:select wire:model="verifyForm.observed_location_id" label="Ubicación encontrada *">
                                                <option value="">—</option>
                                                @foreach($locations as $location)
                                                    <option value="{{ $location->id }}">{{ $location->name }}</option>
                                                @endforeach
                                            </flux:select>
                                            <flux:error name="verifyForm.observed_location_id" />
                                        </flux:field>
                                        <flux:field>
                                            <flux:select wire:model="verifyForm.observed_condition" label="Condición *">
                                                <option value="">—</option>
                                                <option value="new">Nuevo</option>
                                                <option value="good">Bueno</option>
                                                <option value="fair">Regular</option>
                                                <option value="poor">Malo</option>
                                                <option value="unserviceable">Irrecuperable</option>
                                            </flux:select>
                                            <flux:error name="verifyForm.observed_condition" />
                                        </flux:field>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <flux:field><flux:input wire:model="verifyForm.observed_code" label="Código observado" /><flux:error name="verifyForm.observed_code" /></flux:field>
                                        <flux:field><flux:input wire:model="verifyForm.observed_serial_number" label="Serie observada" /><flux:error name="verifyForm.observed_serial_number" /></flux:field>
                                    </div>
                                    <flux:field><flux:textarea wire:model="verifyForm.correction_reason" label="Motivo de corrección (si ya estaba verificado)" rows="1" /></flux:field>
                                    <label class="flex items-center space-x-2 text-sm">
                                        <input type="checkbox" wire:model="verifyForm.not_found" /> <span>No localizado</span>
                                    </label>
                                    <label class="flex items-center space-x-2 text-sm">
                                        <input type="checkbox" wire:model="verifyForm.requires_review" /> <span>Requiere revisión</span>
                                    </label>
                                    <flux:button wire:click="verify" variant="primary" size="sm">Guardar verificación</flux:button>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Sin pendientes. Buen trabajo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $items->links() }}</div>
    </div>

    <div class="bg-white rounded-md shadow-sm border border-slate-200 p-4 space-y-3">
        <h2 class="font-semibold">Registrar hallazgo (bien no esperado)</h2>
        <div class="grid grid-cols-2 gap-2">
            <flux:field>
                <flux:select wire:model="findingForm.finding_type" label="Tipo">
                    <option value="unidentified">Sin identificación verificable</option>
                    <option value="out_of_scope_identified">Identificado fuera de alcance</option>
                    <option value="unknown_identification">Identificación desconocida</option>
                    <option value="possible_duplicate">Posible duplicidad</option>
                </flux:select>
            </flux:field>
            <flux:field>
                <flux:select wire:model="findingForm.observed_location_id" label="Ubicación">
                    <option value="">—</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->name }}</option>
                    @endforeach
                </flux:select>
            </flux:field>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <flux:field><flux:input wire:model="findingForm.observed_code" label="Código observado" /></flux:field>
            <flux:field><flux:input wire:model="findingForm.observed_serial_number" label="Serie observada" /></flux:field>
        </div>
        <flux:field><flux:textarea wire:model="findingForm.observed_description" label="Descripción" rows="2" /><flux:error name="findingForm.observed_description" /></flux:field>
        <flux:button wire:click="registerFinding" variant="primary">Registrar hallazgo</flux:button>
    </div>
</div>
