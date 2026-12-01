<div class="space-y-6">
    <x-wfm.page-header title="Bienes patrimoniales" description="Registro individualizado del patrimonio institucional." search searchWire="search" searchPlaceholder="Código, placa, descripción, serie...">
        <x-slot:actions>
            <flux:button wire:click="openCreate" variant="primary" icon="plus">Registrar bien</flux:button>
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar clear clearWire="clearFilters">
                <flux:select wire:model.live="status" placeholder="Estado" class="w-full sm:!w-40">
                    <flux:select.option value="">Todos</flux:select.option>
                    <flux:select.option value="available">Disponible</flux:select.option>
                    <flux:select.option value="assigned">Asignado</flux:select.option>
                    <flux:select.option value="in_maintenance">En mantenimiento</flux:select.option>
                    <flux:select.option value="damaged">Dañado</flux:select.option>
                    <flux:select.option value="lost">Extraviado</flux:select.option>
                    <flux:select.option value="retired">Baja</flux:select.option>
                </flux:select>
                <flux:select wire:model.live="category_id" placeholder="Categoría" class="w-full sm:!w-44">
                    <flux:select.option value="">Todas</flux:select.option>
                    @foreach($categories as $category)
                        <flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="location_id" placeholder="Ubicación" class="w-full sm:!w-44">
                    <flux:select.option value="">Todas</flux:select.option>
                    @foreach($locations as $location)
                        <flux:select.option value="{{ $location->id }}">{{ $location->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('success'))
        <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">
    <x-wfm.section :title="'Bienes (' . $assets->total() . ')'" class="lg:col-span-3 min-w-0">
        <div wire:loading.delay.class="opacity-50" class="transition-opacity">
            <x-wfm.table :headers="[
                ['label' => 'Código'],
                ['label' => 'Descripción'],
                ['label' => 'Categoría'],
                ['label' => 'Ubicación'],
                ['label' => 'Estado'],
                ['label' => 'Condición'],
                ['label' => 'Acciones', 'align' => 'end'],
            ]" :loading="$assets === null" empty="No se encontraron bienes con esos criterios.">
                @forelse($assets as $asset)
                    <flux:table.row :key="$asset->id">
                        <flux:table.cell class="font-mono text-xs">{{ $asset->code }}</flux:table.cell>
                        <flux:table.cell class="text-xs">{{ $asset->description }}</flux:table.cell>
                        <flux:table.cell class="text-xs">{{ $asset->category->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell class="text-xs">{{ $asset->location->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="{{ match($asset->status->value) { 'available' => 'green', 'assigned' => 'blue', 'in_maintenance' => 'amber', 'damaged' => 'red', 'lost' => 'zinc', 'retired' => 'zinc', default => 'zinc' } }}">{{ $asset->status->label() }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="{{ match($asset->condition->value) { 'new' => 'green', 'good' => 'green', 'fair' => 'amber', 'poor' => 'red', 'unserviceable' => 'red', default => 'zinc' } }}">{{ $asset->condition->label() }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="text-right">
                            <flux:button.group>
                                <flux:button wire:click="selectAsset({{ $asset->id }})" variant="ghost" size="sm" icon="eye" title="Ver en panel" />
                                <flux:button wire:click="openEdit({{ $asset->id }})" variant="ghost" size="sm" icon="pencil-square" title="Editar" :disabled="$asset->status->value === 'retired'" />
                                <flux:button wire:click="openAssign({{ $asset->id }})" variant="ghost" size="sm" icon="user-plus" title="Asignar" :disabled="$asset->status->value !== 'available'" />
                                <flux:button wire:click="openTransfer({{ $asset->id }})" variant="ghost" size="sm" icon="arrows-right-left" title="Transferir" :disabled="in_array($asset->status->value, ['retired', 'lost', 'in_maintenance'])" />
                                <flux:button wire:click="openDispose({{ $asset->id }})" variant="ghost" size="sm" icon="archive-box" title="Dar de baja" :disabled="$asset->status->value === 'retired'" />
                            </flux:button.group>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7">
                            <x-wfm.empty icon="archive-box" message="Sin bienes registrados" description="Registra el primer bien patrimonial para comenzar el inventario." />
                            <div class="flex justify-center pb-6">
                                <flux:button wire:click="openCreate" variant="primary" icon="plus">Registrar bien</flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
        </div>

        <div class="mt-4">
            {{ $assets->links() }}
        </div>
    </x-wfm.section>

    <aside class="lg:col-span-2 lg:sticky lg:top-4 min-w-0">
        <div class="rounded-md border border-wfm-hairline bg-white" style="border-radius:6px">
            @if($this->panelAsset)
                <div class="flex items-center justify-between border-b border-wfm-hairline px-3.5 py-2.5">
                    <div class="min-w-0">
                        <h3 class="type-headline-md truncate text-slate-900 font-mono">{{ $this->panelAsset->code }}</h3>
                        <p class="type-body-dense mt-0.5 truncate text-slate-500">{{ $this->panelAsset->description }}</p>
                    </div>
                    <flux:button wire:click="clearSelection" variant="ghost" size="sm" icon="x-mark" title="Cerrar panel" />
                </div>
                <div class="flex gap-1 border-b border-wfm-hairline px-3.5 py-2">
                    <flux:button wire:click="showPanelTab('resumen')" variant="{{ $panelTab === 'resumen' ? 'primary' : 'ghost' }}" size="sm">Resumen</flux:button>
                    <flux:button wire:click="showPanelTab('historial')" variant="{{ $panelTab === 'historial' ? 'primary' : 'ghost' }}" size="sm">Historial</flux:button>
                </div>
                @if($panelTab === 'resumen')
                    <div class="grid grid-cols-1 gap-3 p-3.5 text-xs">
                        <div class="flex items-center gap-2">
                            <flux:badge size="sm" color="{{ match($this->panelAsset->status->value) { 'available' => 'green', 'assigned' => 'blue', 'in_maintenance' => 'amber', 'damaged' => 'red', 'lost' => 'zinc', 'retired' => 'zinc', default => 'zinc' } }}">{{ $this->panelAsset->status->label() }}</flux:badge>
                            <flux:badge size="sm" color="{{ match($this->panelAsset->condition->value) { 'new' => 'green', 'good' => 'green', 'fair' => 'amber', 'poor' => 'red', 'unserviceable' => 'red', default => 'zinc' } }}">{{ $this->panelAsset->condition->label() }}</flux:badge>
                        </div>
                        @php($custodian = $this->panelAsset->custodianEmployee ? $this->panelAsset->custodianEmployee->first_name . ' ' . $this->panelAsset->custodianEmployee->last_name : ($this->panelAsset->custodianUnit?->name ?? '—'))
                        <dl class="grid grid-cols-2 gap-x-3 gap-y-2">
                            <div><dt class="text-slate-500">Categoría</dt><dd class="font-medium text-slate-900">{{ $this->panelAsset->category->name ?? '—' }}</dd></div>
                            <div><dt class="text-slate-500">Núm. patrimonial</dt><dd class="font-mono">{{ $this->panelAsset->asset_number ?? '—' }}</dd></div>
                            <div><dt class="text-slate-500">Marca / Modelo</dt><dd class="font-medium text-slate-900">{{ $this->panelAsset->brand->name ?? '—' }} {{ $this->panelAsset->model ?? '' }}</dd></div>
                            <div><dt class="text-slate-500">Serie</dt><dd class="font-mono">{{ $this->panelAsset->serial_number ?? '—' }}</dd></div>
                            <div><dt class="text-slate-500">Unidad</dt><dd class="font-medium text-slate-900">{{ $this->panelAsset->organizationalUnit->name ?? '—' }}</dd></div>
                            <div><dt class="text-slate-500">Ubicación</dt><dd class="font-medium text-slate-900">{{ $this->panelAsset->location->name ?? '—' }}</dd></div>
                            <div class="col-span-2"><dt class="text-slate-500">Custodio</dt><dd class="font-medium text-slate-900">{{ $custodian }}</dd></div>
                        </dl>
                        <div class="flex flex-wrap gap-2 border-t border-wfm-hairline pt-3">
                            <flux:button wire:click="openEdit({{ $this->panelAsset->id }})" variant="ghost" size="sm" icon="pencil-square" :disabled="$this->panelAsset->status->value === 'retired'">Editar</flux:button>
                            <flux:button wire:click="openAssign({{ $this->panelAsset->id }})" variant="ghost" size="sm" icon="user-plus" :disabled="$this->panelAsset->status->value !== 'available'">Asignar</flux:button>
                            <flux:button wire:click="openTransfer({{ $this->panelAsset->id }})" variant="ghost" size="sm" icon="arrows-right-left" :disabled="in_array($this->panelAsset->status->value, ['retired', 'lost', 'in_maintenance'])">Transferir</flux:button>
                            <flux:button wire:click="openDispose({{ $this->panelAsset->id }})" variant="ghost" size="sm" icon="archive-box" :disabled="$this->panelAsset->status->value === 'retired'">Baja</flux:button>
                        </div>
                        <flux:link href="{{ route('inventory.assets.show', $this->panelAsset) }}" variant="ghost" class="text-xs">Abrir ficha completa →</flux:link>
                    </div>
                @else
                    <ul class="divide-y divide-wfm-hairline">
                        @forelse($this->panelMovements as $movement)
                            <li class="px-3.5 py-2 text-xs" wire:key="panel-movement-{{ $movement->id }}">
                                <div class="font-medium text-slate-900">{{ $movement->movement_type->label() }}</div>
                                <div class="truncate text-slate-500">{{ $movement->description }}</div>
                                <div class="text-slate-400">{{ $movement->occurred_at?->format('Y-m-d H:i') }}</div>
                            </li>
                        @empty
                            <li class="px-3.5 py-6 text-center text-xs text-slate-500">Sin movimientos registrados.</li>
                        @endforelse
                    </ul>
                @endif
            @else
                <div class="p-3.5">
                    <x-wfm.empty icon="archive-box" message="Sin bien seleccionado" description="Elige un bien del listado para ver su detalle aquí." />
                </div>
            @endif
        </div>
    </aside>
    </div>

    <flux:modal name="asset-create" class="w-full md:max-w-2xl">
        <form wire:submit="saveCreate" class="space-y-4">
            @if(session('error'))
                <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
            @endif
            <div>
                <flux:heading size="lg">Registrar bien</flux:heading>
                <flux:subheading>Registro individual de un bien patrimonial.</flux:subheading>
            </div>
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model="assetForm.category_id" label="Categoría *" required>
                        <option value="">Selecciona una categoría</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assetForm.category_id" />
                </flux:field>
                <flux:field>
                    <flux:input wire:model="assetForm.description" label="Descripción *" placeholder="Laptop para operaciones" required />
                    <flux:error name="assetForm.description" />
                </flux:field>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <flux:field>
                        <flux:select wire:model="assetForm.brand_id" label="Marca">
                            <option value="">Sin marca</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="assetForm.brand_id" />
                    </flux:field>
                    <flux:field>
                        <flux:input wire:model="assetForm.model" label="Modelo" placeholder="Latitude 5440" />
                        <flux:error name="assetForm.model" />
                    </flux:field>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <flux:field>
                        <flux:input wire:model="assetForm.serial_number" label="Serie" />
                        <flux:error name="assetForm.serial_number" />
                    </flux:field>
                    <flux:field>
                        <flux:input wire:model="assetForm.asset_number" label="Número patrimonial" />
                        <flux:error name="assetForm.asset_number" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:select wire:model="assetForm.organizational_unit_id" label="Unidad organizativa *" required>
                        <option value="">Selecciona una unidad</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assetForm.organizational_unit_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="assetForm.location_id" label="Ubicación física *" required>
                        <option value="">Selecciona una ubicación</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assetForm.location_id" />
                </flux:field>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <flux:field>
                        <flux:select wire:model="assetForm.condition" label="Condición *">
                            <option value="new">Nuevo</option>
                            <option value="good">Bueno</option>
                            <option value="fair">Regular</option>
                            <option value="poor">Malo</option>
                            <option value="unserviceable">Irrecuperable</option>
                        </flux:select>
                        <flux:error name="assetForm.condition" />
                    </flux:field>
                    <flux:field>
                        <flux:input wire:model="assetForm.acquisition_value" label="Valor adquisición" type="number" step="0.01" min="0" />
                        <flux:error name="assetForm.acquisition_value" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:textarea wire:model="assetForm.observations" label="Observaciones" rows="3" />
                    <flux:error name="assetForm.observations" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveCreate">Guardar</span>
                    <span wire:loading wire:target="saveCreate">Guardando...</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="asset-edit" class="w-full md:max-w-2xl">
        <form wire:submit="saveEdit" class="space-y-4">
            @if(session('error'))
                <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
            @endif
            <div>
                <flux:heading size="lg">Editar {{ $selectedAsset?->code }}</flux:heading>
                <flux:subheading>Actualización descriptiva del bien.</flux:subheading>
            </div>
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model="assetForm.category_id" label="Categoría *" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assetForm.category_id" />
                </flux:field>
                <flux:field>
                    <flux:input wire:model="assetForm.description" label="Descripción *" required />
                    <flux:error name="assetForm.description" />
                </flux:field>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <flux:field>
                        <flux:select wire:model="assetForm.condition" label="Condición *">
                            <option value="new">Nuevo</option>
                            <option value="good">Bueno</option>
                            <option value="fair">Regular</option>
                            <option value="poor">Malo</option>
                            <option value="unserviceable">Irrecuperable</option>
                        </flux:select>
                        <flux:error name="assetForm.condition" />
                    </flux:field>
                    <flux:field>
                        <flux:input wire:model="assetForm.asset_number" label="Número patrimonial" />
                        <flux:error name="assetForm.asset_number" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:textarea wire:model="assetForm.observations" label="Observaciones" rows="3" />
                    <flux:error name="assetForm.observations" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveEdit">Guardar cambios</span>
                    <span wire:loading wire:target="saveEdit">Guardando...</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="asset-assign" class="w-full md:max-w-2xl">
        <form wire:submit="saveAssign" class="space-y-4">
            @if(session('error'))
                <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
            @endif
            <div>
                <flux:heading size="lg">Asignar {{ $selectedAsset?->code }}</flux:heading>
                <flux:subheading>{{ $selectedAsset?->description }}</flux:subheading>
            </div>
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model.live="assignmentForm.custodian_type" label="Tipo de custodio *">
                        <option value="employee">Empleado</option>
                        <option value="organizational_unit">Unidad organizativa</option>
                    </flux:select>
                    <flux:error name="assignmentForm.custodian_type" />
                </flux:field>
                @if($assignmentForm->custodian_type === 'employee')
                    <flux:field>
                        <flux:select wire:model="assignmentForm.custodian_employee_id" label="Empleado *">
                            <option value="">Selecciona un empleado</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->first_name }} {{ $employee->last_name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="assignmentForm.custodian_employee_id" />
                    </flux:field>
                @else
                    <flux:field>
                        <flux:select wire:model="assignmentForm.custodian_unit_id" label="Unidad custodia *">
                            <option value="">Selecciona una unidad</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="assignmentForm.custodian_unit_id" />
                    </flux:field>
                @endif
                <flux:field>
                    <flux:select wire:model="assignmentForm.organizational_unit_id" label="Unidad organizativa de adscripción *" required>
                        <option value="">Selecciona una unidad</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assignmentForm.organizational_unit_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="assignmentForm.location_id" label="Ubicación física *" required>
                        <option value="">Selecciona una ubicación</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="assignmentForm.location_id" />
                </flux:field>
                <flux:field>
                    <flux:textarea wire:model="assignmentForm.observations" label="Observaciones" rows="2" />
                    <flux:error name="assignmentForm.observations" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveAssign">Confirmar asignación</span>
                    <span wire:loading wire:target="saveAssign">Confirmando...</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="asset-transfer" class="w-full md:max-w-2xl">
        <form wire:submit="saveTransfer" class="space-y-4">
            @if(session('error'))
                <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
            @endif
            <div>
                <flux:heading size="lg">Transferir {{ $selectedAsset?->code }}</flux:heading>
                <flux:subheading>{{ $selectedAsset?->description }}</flux:subheading>
            </div>
            <flux:error name="transferForm.asset_id" />
            @php($currentCustodian = $selectedAsset?->custodianEmployee ? $selectedAsset->custodianEmployee->first_name . ' ' . $selectedAsset->custodianEmployee->last_name : ($selectedAsset?->custodianUnit?->name ?? 'Sin asignar'))
            <div class="rounded-md border border-wfm-hairline bg-slate-50 px-3.5 py-2.5 text-sm">
                <span class="text-slate-500">Custodio actual:</span>
                <span class="font-medium text-slate-900">{{ $currentCustodian }}</span>
                <span class="text-slate-400"> → </span>
                <span class="text-slate-500">Nuevo custodio:</span>
                <span class="font-medium text-slate-900">
                    @if($transferForm->destination_custodian_type === 'employee' && $transferForm->destination_custodian_employee_id)
                        {{ $employees->firstWhere('id', (int) $transferForm->destination_custodian_employee_id)?->first_name }} {{ $employees->firstWhere('id', (int) $transferForm->destination_custodian_employee_id)?->last_name }}
                    @elseif($transferForm->destination_custodian_type === 'organizational_unit' && $transferForm->destination_custodian_unit_id)
                        {{ $units->firstWhere('id', (int) $transferForm->destination_custodian_unit_id)?->name }}
                    @else
                        <span class="text-slate-400">pendiente de selección</span>
                    @endif
                </span>
            </div>
            <div class="grid grid-cols-1 gap-4">
                <flux:field>
                    <flux:select wire:model="transferForm.destination_unit_id" label="Unidad destino *" required>
                        <option value="">Selecciona una unidad</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="transferForm.destination_unit_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="transferForm.destination_location_id" label="Ubicación destino *" required>
                        <option value="">Selecciona una ubicación</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="transferForm.destination_location_id" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model.live="transferForm.destination_custodian_type" label="Tipo de custodio destino *">
                        <option value="employee">Empleado</option>
                        <option value="organizational_unit">Unidad organizativa</option>
                    </flux:select>
                    <flux:error name="transferForm.destination_custodian_type" />
                </flux:field>
                @if($transferForm->destination_custodian_type === 'employee')
                    <flux:field>
                        <flux:select wire:model="transferForm.destination_custodian_employee_id" label="Nuevo custodio (empleado) *">
                            <option value="">Selecciona un empleado</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->first_name }} {{ $employee->last_name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="transferForm.destination_custodian_employee_id" />
                    </flux:field>
                @else
                    <flux:field>
                        <flux:select wire:model="transferForm.destination_custodian_unit_id" label="Nuevo custodio (unidad) *">
                            <option value="">Selecciona una unidad</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="transferForm.destination_custodian_unit_id" />
                    </flux:field>
                @endif
                <flux:field>
                    <flux:textarea wire:model="transferForm.reason" label="Motivo *" rows="3" required />
                    <flux:error name="transferForm.reason" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveTransfer">Confirmar transferencia</span>
                    <span wire:loading wire:target="saveTransfer">Confirmando...</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="asset-dispose" class="w-full md:max-w-2xl">
        <form wire:submit="saveDispose" class="space-y-4">
            @if(session('error'))
                <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
            @endif
            <div>
                <flux:heading size="lg">Dar de baja {{ $selectedAsset?->code }}</flux:heading>
                <flux:subheading>Esta acción inicia el proceso formal de disposición.</flux:subheading>
            </div>
            <div class="grid grid-cols-1 gap-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <flux:field>
                        <flux:select wire:model="disposalForm.reason" label="Motivo *">
                            <option value="irreparable">Irreparable</option>
                            <option value="obsolete">Obsoleto</option>
                            <option value="surplus">Excedente</option>
                            <option value="lost">Extraviado</option>
                            <option value="stolen">Sustraído</option>
                            <option value="destroyed">Destruido</option>
                            <option value="damaged">Dañado</option>
                            <option value="other">Otro</option>
                        </flux:select>
                        <flux:error name="disposalForm.reason" />
                    </flux:field>
                    <flux:field>
                        <flux:select wire:model="disposalForm.method" label="Método *">
                            <option value="recycling">Reciclaje</option>
                            <option value="donation">Donación</option>
                            <option value="sale">Venta</option>
                            <option value="destruction">Destrucción</option>
                            <option value="return_to_supplier">Devolución al proveedor</option>
                            <option value="scrapping">Desmantelamiento</option>
                            <option value="not_applicable">No aplica</option>
                        </flux:select>
                        <flux:error name="disposalForm.method" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:textarea wire:model="disposalForm.justification" label="Justificación *" rows="3" required />
                    <flux:error name="disposalForm.justification" />
                </flux:field>
            </div>
            <div class="flex justify-end space-x-4">
                <flux:modal.close><flux:button variant="ghost">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="saveDispose">Solicitar baja</span>
                    <span wire:loading wire:target="saveDispose">Registrando...</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
