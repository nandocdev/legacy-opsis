<div class="space-y-4">
    <x-wfm.page-header title="Estructura Organizacional" description="Administra el organigrama institucional y operativo desde una única jerarquía.">
        <x-slot:actions>
            <flux:button wire:click="expandAll" variant="ghost" size="sm">Expandir todo</flux:button>
            <flux:button wire:click="collapseAll" variant="ghost" size="sm">Contraer todo</flux:button>
            <flux:button wire:click="exportCsv" variant="ghost" size="sm" icon="arrow-down-tray">Exportar</flux:button>
            @can('create', \App\Modules\OrganizationModule\Models\OrganizationalUnit::class)
                <flux:button wire:click="openImportModal" variant="ghost" size="sm" icon="arrow-up-tray">Importar CSV</flux:button>
                <flux:button wire:click="openCreateModal" variant="primary" size="sm" icon="plus">Nueva Unidad</flux:button>
            @endcan
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Buscar por código, nombre, sigla o responsable..." class="w-full sm:!w-64" />
                <flux:select wire:model.live="typeFilter" placeholder="Todos los tipos" class="w-full sm:!w-40">
                    <flux:select.option value="">Todos los tipos</flux:select.option>
                    @foreach($typeOptions as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="statusFilter" placeholder="Todos los estados" class="w-full sm:!w-36">
                    <flux:select.option value="">Todos los estados</flux:select.option>
                    <flux:select.option value="1">Activas</flux:select.option>
                    <flux:select.option value="0">Inactivas</flux:select.option>
                </flux:select>
                <flux:select wire:model.live="responsibilityFilter" placeholder="Responsable" class="w-full sm:!w-44">
                    <flux:select.option value="">Todos (responsable)</flux:select.option>
                    <flux:select.option value="assigned">Con responsable</flux:select.option>
                    <flux:select.option value="missing">Sin responsable ({{ $unitsWithoutResponsibleCount }})</flux:select.option>
                </flux:select>
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    @if($errorMessage !== '')
        <flux:callout variant="danger" icon="exclamation-triangle">
            {{ $errorMessage }}
        </flux:callout>
    @endif

    <x-wfm.section title="Árbol Organizacional ({{ $totalUnits }} unidades)">
        <div class="table-wfm-wrap">
            <div class="touch-scroll overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead class="sticky top-0 z-10">
                        <tr>
                            <th scope="col" class="table-wfm-head-cell text-left">Unidad / Jerarquía</th>
                            <th scope="col" class="table-wfm-head-cell text-left">Código</th>
                            <th scope="col" class="table-wfm-head-cell text-left">Tipo</th>
                            <th scope="col" class="table-wfm-head-cell text-left">Responsable</th>
                            <th scope="col" class="table-wfm-head-cell text-left">Miembros</th>
                            <th scope="col" class="table-wfm-head-cell text-left">Estado</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wfm-hairline bg-white">
                        @forelse($visibleRows as $row)
                            @php
                                $node = $row['node'];
                                $unit = $node->unit;
                            @endphp
                            <tr wire:key="org-unit-{{ $unit->id }}" class="hover:bg-slate-50 transition-colors">
                                <td class="px-2.5 py-1.5 text-xs text-slate-900">
                                    <div class="flex items-center gap-1.5" style="padding-left: {{ $node->depth * 20 }}px;">
                                        @if($row['hasChildren'])
                                            <button
                                                type="button"
                                                wire:click="toggleExpand({{ $unit->id }})"
                                                class="inline-flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                                title="{{ $row['isExpanded'] ? 'Contraer' : 'Expandir' }}"
                                            >
                                                <flux:icon :name="$row['isExpanded'] ? 'chevron-down' : 'chevron-right'" class="size-3.5" />
                                            </button>
                                        @else
                                            <span class="inline-block w-5"></span>
                                        @endif

                                        <a href="{{ route('organization.unit-detail', $unit->id) }}" wire:navigate class="font-medium text-slate-900 hover:text-wfm-operational hover:underline">
                                            {{ $unit->name }}
                                        </a>
                                        @if($unit->acronym)
                                            <span class="text-[11px] text-slate-500">({{ $unit->acronym }})</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-2.5 py-1.5 text-xs font-medium tabular-nums text-slate-700">{{ $unit->code }}</td>
                                <td class="px-2.5 py-1.5">
                                    <flux:badge size="sm" color="zinc">{{ $unit->typeLabel }}</flux:badge>
                                </td>
                                <td class="px-2.5 py-1.5">
                                    @if(isset($responsibles[$unit->id]))
                                        <div class="text-xs font-medium text-slate-900">{{ $responsibles[$unit->id]->employeeFullName }}</div>
                                        <div class="text-[11px] tabular-nums text-slate-500">{{ $responsibles[$unit->id]->employeeNumber }}</div>
                                    @else
                                        <flux:badge size="sm" color="amber">Sin responsable</flux:badge>
                                    @endif
                                </td>
                                <td class="px-2.5 py-1.5">
                                    @php($memberCount = $memberCounts[$unit->id] ?? ['direct' => 0, 'total' => 0])
                                    <div class="text-xs font-medium tabular-nums text-slate-900" title="Suma del nivel inferior inmediato">{{ $memberCount['total'] }}</div>
                                    <div class="text-[11px] tabular-nums text-slate-500">{{ $memberCount['direct'] }} directos</div>
                                </td>
                                <td class="px-2.5 py-1.5">
                                    <x-wfm.agent-status
                                        :status="$unit->isActive ? 'available' : 'offline'"
                                        :label="$unit->isActive ? 'Activa' : 'Inactiva'"
                                        size="xs"
                                    />
                                </td>
                                <td class="px-2.5 py-1.5 text-right">
                                    <div class="inline-flex items-center gap-0.5">
                                        <flux:button href="{{ route('organization.unit-detail', $unit->id) }}" variant="ghost" size="xs" icon="eye" title="Ver detalle" wire:navigate />
                                        <flux:button wire:click="openCreateModal({{ $unit->id }})" variant="ghost" size="xs" icon="plus" title="Agregar unidad hija" />
                                        <flux:button wire:click="openEditModal({{ $unit->id }})" variant="ghost" size="xs" icon="pencil-square" title="Editar" />
                                        <flux:button wire:click="openMoveModal({{ $unit->id }})" variant="ghost" size="xs" icon="arrows-right-left" title="Mover unidad" />
                                        <flux:button wire:click="moveOrder({{ $unit->id }}, 'up')" variant="ghost" size="xs" icon="arrow-up" title="Subir orden" />
                                        <flux:button wire:click="moveOrder({{ $unit->id }}, 'down')" variant="ghost" size="xs" icon="arrow-down" title="Bajar orden" />
                                        @if($unit->isActive)
                                            <flux:button wire:click="deactivateUnit({{ $unit->id }})" variant="ghost" size="xs" icon="pause-circle" title="Desactivar" />
                                        @else
                                            <flux:button wire:click="activateUnit({{ $unit->id }})" variant="ghost" size="xs" icon="play-circle" title="Activar" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-4">
                                    <x-wfm.empty icon="building-office-2" message="No se encontraron unidades organizacionales con los filtros actuales." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </x-wfm.section>

    <flux:modal wire:model="showUnitModal" class="w-full max-w-lg">
        <form wire:submit="saveUnit" class="space-y-4">
            <div class="border-b border-wfm-hairline pb-3">
                <flux:heading size="lg">
                    {{ $editingUnitId === null ? 'Crear Unidad Organizacional' : 'Editar Unidad Organizacional' }}
                </flux:heading>
                <p class="type-body-dense mt-0.5 text-slate-500">
                    {{ $editingUnitId === null ? 'Define la jerarquía, identificación y clasificación operativa de la unidad.' : 'Actualiza los datos de identificación y clasificación. Para reubicarla usa la acción Mover unidad.' }}
                </p>
            </div>

            @if($errorMessage !== '')
                <flux:callout variant="danger" icon="exclamation-triangle">
                    {{ $errorMessage }}
                </flux:callout>
            @endif

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @if($editingUnitId === null)
                    <div class="sm:col-span-2">
                        <flux:field>
                            <flux:select wire:model="form.parent_id" label="Unidad Superior">
                                <flux:select.option value="">— Nivel Raíz (Sin unidad superior) —</flux:select.option>
                                @foreach($flatUnits as $item)
                                    <flux:select.option value="{{ $item['id'] }}">{{ $item['label'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="form.parent_id" />
                        </flux:field>
                    </div>
                @endif

                <flux:field>
                    <flux:input wire:model="form.code" label="Código *" placeholder="Ej. DIR-002" required />
                    <flux:error name="form.code" />
                </flux:field>

                <flux:field>
                    <flux:input wire:model="form.acronym" label="Sigla" placeholder="Ej. CCS" />
                    <flux:error name="form.acronym" />
                </flux:field>

                <div class="sm:col-span-2">
                    <flux:field>
                        <flux:input wire:model="form.name" label="Nombre de la unidad *" placeholder="Ej. Departamento de Operaciones" required />
                        <flux:error name="form.name" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:select wire:model="form.type" label="Tipo de unidad *" required>
                        @foreach($typeOptions as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.type" />
                </flux:field>

                <flux:field>
                    <flux:input wire:model="form.sort_order" type="number" min="0" label="Orden de visualización" />
                    <flux:error name="form.sort_order" />
                </flux:field>

                <div class="sm:col-span-2">
                    <flux:field>
                        <flux:textarea wire:model="form.description" label="Descripción" placeholder="Propósito o alcance operativo de la unidad..." rows="3" />
                        <flux:error name="form.description" />
                    </flux:field>
                </div>

                @can('assign', \App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility::class)
                    @if($editingUnitId === null || $form->is_active)
                        <div class="sm:col-span-2">
                            <flux:field>
                                <flux:select wire:model="form.responsible_employee_id" label="Responsable de la unidad">
                                    <flux:select.option value="">— Sin responsable asignado —</flux:select.option>
                                    @foreach($activeEmployees as $emp)
                                        <flux:select.option value="{{ $emp->id }}">
                                            {{ $emp->employeeNumber }} · {{ $emp->fullName }}
                                        </flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:description>
                                    {{ $editingUnitId === null ? 'Opcional. Se registrará vigente desde hoy.' : 'Cambiar o limpiar este campo registra el relevo o cierre desde hoy.' }}
                                </flux:description>
                                <flux:error name="form.responsible_employee_id" />
                            </flux:field>
                        </div>
                    @endif
                @endcan

                @if($editingUnitId === null)
                    <div class="sm:col-span-2">
                        <flux:field>
                            <flux:checkbox wire:model="form.is_active" label="Unidad activa al crear" />
                            <flux:error name="form.is_active" />
                        </flux:field>
                    </div>
                @endif
            </div>

            <div class="flex justify-end gap-2 border-t border-wfm-hairline pt-3">
                <flux:button type="button" wire:click="$set('showUnitModal', false)" variant="ghost" size="sm">Cancelar</flux:button>
                <flux:button type="submit" variant="primary" size="sm">
                    {{ $editingUnitId === null ? 'Crear Unidad' : 'Guardar Cambios' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showMoveModal" class="max-w-md">
        <form wire:submit="confirmMove" class="space-y-4">
            <flux:heading size="lg">Mover Unidad Organizacional</flux:heading>

            @if($errorMessage !== '')
                <flux:callout variant="danger" icon="exclamation-triangle">
                    {{ $errorMessage }}
                </flux:callout>
            @endif

            <flux:select wire:model="targetParentId" label="Nueva Unidad Superior">
                <flux:select.option value="">— Nivel Raíz (Sin padre) —</flux:select.option>
                @foreach($flatUnits as $item)
                    @if($item['id'] !== $movingUnitId)
                        <flux:select.option value="{{ $item['id'] }}">{{ $item['label'] }}</flux:select.option>
                    @endif
                @endforeach
            </flux:select>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button type="button" wire:click="$set('showMoveModal', false)" variant="ghost">Cancelar</flux:button>
                <flux:button type="submit" variant="primary">Confirmar traslado</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showImportModal" class="w-full max-w-lg">
        <form wire:submit="importCsv" class="space-y-4">
            <flux:heading size="lg">Importar unidades (CSV)</flux:heading>
            <p class="type-body-dense text-slate-500">
                Columnas: <span class="tabular-nums font-medium">code, parent_code, name, acronym, type, sort_order, description, is_active</span>.
                El <span class="font-medium">code</span> existente actualiza la unidad; uno nuevo la crea (el padre solo aplica al crear).
            </p>

            <input
                type="file"
                wire:model="importFile"
                accept=".csv,.txt"
                class="block w-full text-xs text-slate-600 file:mr-3 file:rounded file:border file:border-wfm-hairline file:bg-slate-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-700"
            />
            <flux:error name="importFile" />

            @if($importSummary !== '')
                <flux:callout variant="success" icon="check-circle">{{ $importSummary }}</flux:callout>
            @endif

            @if($importErrors !== [])
                <div class="rounded border border-red-200 bg-red-50 p-3 text-xs text-red-800">
                    <div class="mb-1 font-semibold">Filas con errores ({{ count($importErrors) }}):</div>
                    <ul class="max-h-40 list-disc space-y-0.5 overflow-y-auto pl-5">
                        @foreach($importErrors as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex justify-end gap-2 border-t border-wfm-hairline pt-3">
                <flux:button type="button" wire:click="$set('showImportModal', false)" variant="ghost" size="sm">Cerrar</flux:button>
                <flux:button type="submit" variant="primary" size="sm">Importar</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
