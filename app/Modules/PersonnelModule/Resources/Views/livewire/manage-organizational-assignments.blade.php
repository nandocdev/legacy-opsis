<div class="space-y-4">
    <x-wfm.page-header title="Asignaciones Organizacionales" description="Mueve colaboradores entre unidades del árbol organizacional, asigna personal sin unidad o desasigna registros vigentes.">
        <x-slot:filters>
            <x-wfm.filter-bar>
                <div class="flex flex-wrap items-center gap-2 w-full">
                    <div class="flex items-center gap-2">
                        <span class="type-label-caps text-slate-500">Vigencia</span>
                        <flux:input wire:model="validFrom" type="date" class="w-40" />
                    </div>
                    <flux:input wire:model="reason" placeholder="Motivo del movimiento o traslado (opcional)..." class="w-full sm:!w-80" />
                </div>
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('success'))
        <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
    @endif

    @if($errorMessage !== '')
        <flux:callout variant="danger" icon="exclamation-triangle">{{ $errorMessage }}</flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        {{-- PANEL IZQUIERDO: Árbol origen + Colaboradores del origen --}}
        <div class="xl:col-span-5 flex flex-col gap-4">
            <x-wfm.section title="1. Origen en Árbol Organizacional">
                <div class="max-h-60 overflow-y-auto divide-y divide-wfm-hairline rounded border border-wfm-hairline">
                    <button
                        type="button"
                        wire:click="selectSourceUnit(null)"
                        class="flex w-full items-center justify-between px-3 py-2 text-left text-xs transition-colors {{ $sourceUnitId === null ? 'bg-slate-900 text-white' : 'bg-white text-slate-800 hover:bg-slate-50' }}"
                    >
                        <span class="flex items-center gap-2 font-medium">
                            <flux:icon name="user-minus" class="size-3.5" />
                            Sin unidad asignada
                        </span>
                        <span class="rounded px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $sourceUnitId === null ? 'bg-white/15 text-white' : 'bg-amber-50 text-amber-700' }}">
                            {{ $unassignedCount }}
                        </span>
                    </button>

                    @foreach($visibleTreeNodes as $row)
                        @php
                            $node = $row['node'];
                            $unit = $node->unit;
                            $isSelected = $sourceUnitId === $unit->id;
                            $count = $unitCounts[$unit->id] ?? 0;
                        @endphp
                        <div
                            wire:key="tree-src-{{ $unit->id }}"
                            class="flex items-center justify-between px-2 py-1.5 text-xs transition-colors {{ $isSelected ? 'bg-slate-900 text-white' : 'bg-white text-slate-800 hover:bg-slate-50' }}"
                        >
                            <div class="flex min-w-0 flex-1 items-center gap-1" style="padding-left: {{ $node->depth * 14 }}px;">
                                @if($row['hasChildren'])
                                    <button
                                        type="button"
                                        wire:click="toggleExpandUnit({{ $unit->id }})"
                                        class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded {{ $isSelected ? 'text-white hover:bg-white/10' : 'text-slate-500 hover:bg-slate-100' }}"
                                    >
                                        <flux:icon :name="$row['isExpanded'] ? 'chevron-down' : 'chevron-right'" class="size-3.5" />
                                    </button>
                                @else
                                    <span class="inline-block w-5 shrink-0"></span>
                                @endif

                                @if($row['allowed'])
                                    <button
                                        type="button"
                                        wire:click="selectSourceUnit({{ $unit->id }})"
                                        class="flex min-w-0 flex-1 items-center gap-1.5 text-left"
                                    >
                                        <span class="truncate font-medium">{{ $unit->name }}</span>
                                        <span class="shrink-0 text-[10px] tabular-nums {{ $isSelected ? 'text-slate-300' : 'text-slate-400' }}">{{ $unit->code }}</span>
                                    </button>
                                @else
                                    <span class="truncate text-slate-400">{{ $unit->name }}</span>
                                @endif
                            </div>

                            <span class="ml-2 shrink-0 rounded px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $isSelected ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700' }}">
                                {{ $count }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </x-wfm.section>

            <x-wfm.section :title="'Colaboradores en Origen (' . count($sourceEmployees) . ')'">
                <x-slot:actions>
                    <flux:input wire:model.live.debounce.250ms="search" placeholder="Filtrar origen..." class="w-44" />
                </x-slot:actions>

                <div class="max-h-80 overflow-y-auto divide-y divide-wfm-hairline rounded border border-wfm-hairline">
                    @forelse($sourceEmployees as $emp)
                        <div
                            wire:key="src-emp-{{ $emp->id }}"
                            class="flex items-center justify-between gap-2 px-3 py-2 text-xs hover:bg-slate-50"
                        >
                            <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5">
                                <input
                                    type="checkbox"
                                    wire:model.live="selectedLeftIds"
                                    value="{{ $emp->id }}"
                                    class="h-3.5 w-3.5 rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                                />
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-slate-900">{{ $emp->fullName }}</div>
                                    <div class="truncate text-[11px] tabular-nums text-slate-500">{{ $emp->employeeNumber }}</div>
                                </div>
                            </label>

                            <div class="flex shrink-0 items-center gap-1">
                                <flux:button wire:click="openHistory({{ $emp->id }})" variant="ghost" size="xs" icon="clock" title="Ver historial" />
                                @if($emp->organizationalUnitId !== null)
                                    <flux:button wire:click="unassign({{ $emp->id }})" variant="ghost" size="xs" icon="user-minus" title="Desasignar" />
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-4">
                            <x-wfm.empty icon="user-group" message="No hay colaboradores en el origen seleccionado." />
                        </div>
                    @endforelse
                </div>
            </x-wfm.section>
        </div>

        {{-- COLUMNA CENTRAL: Acciones de movimiento --}}
        <div class="xl:col-span-2 flex flex-row xl:flex-col items-center justify-center gap-3 py-2">
            <div class="w-full rounded-md border border-wfm-hairline bg-white p-3 text-center space-y-2.5">
                <div class="type-label-caps text-slate-500">Acciones</div>

                <flux:button
                    wire:click="moveSelectedToTarget"
                    variant="primary"
                    size="sm"
                    icon="arrow-right"
                    class="w-full"
                    :disabled="$targetUnitId === null || count($selectedLeftIds) === 0"
                >
                    Mover / Asignar ({{ count($selectedLeftIds) }})
                </flux:button>

                <flux:button
                    wire:click="unassignSelected"
                    variant="outline"
                    size="sm"
                    icon="user-minus"
                    class="w-full"
                    :disabled="count($selectedRightIds) === 0"
                >
                    Desasignar ({{ count($selectedRightIds) }})
                </flux:button>

                <p class="text-[11px] leading-relaxed text-slate-500">
                    Selecciona unidad origen, marca colaboradores y elige una unidad destino.
                </p>
            </div>
        </div>

        {{-- PANEL DERECHO: Unidad destino + Colaboradores asignados --}}
        <div class="xl:col-span-5 flex flex-col gap-4">
            <x-wfm.section title="2. Unidad Organizacional Destino">
                <div class="space-y-3">
                    <flux:select wire:model.live="targetUnitId" label="Seleccionar Unidad Destino">
                        <flux:select.option value="">Seleccionar unidad...</flux:select.option>
                        @foreach($units as $u)
                            <flux:select.option value="{{ $u['id'] }}">{{ $u['label'] }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    @if($targetUnitId !== null)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded border border-wfm-hairline bg-slate-50 px-3 py-2 text-xs">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $unitLabels[$targetUnitId] ?? 'Unidad #'.$targetUnitId }}</div>
                                <div class="text-[11px] text-slate-500">
                                    Responsable:
                                    <span class="font-medium text-slate-700">{{ $targetResponsible?->employeeFullName ?? 'Sin responsable' }}</span>
                                </div>
                            </div>
                            <flux:badge size="sm" color="zinc">{{ count($targetEmployees) }} asignados</flux:badge>
                        </div>
                    @endif
                </div>
            </x-wfm.section>

            <x-wfm.section :title="'Colaboradores en Destino (' . count($targetEmployees) . ')'">
                <x-slot:actions>
                    <flux:input wire:model.live.debounce.250ms="targetSearch" placeholder="Filtrar destino..." class="w-44" />
                </x-slot:actions>

                @if($targetUnitId === null)
                    <x-wfm.empty icon="building-office-2" message="Selecciona una unidad organizacional destino para ver y gestionar su personal." />
                @else
                    <div class="max-h-80 overflow-y-auto divide-y divide-wfm-hairline rounded border border-wfm-hairline">
                        @forelse($targetEmployees as $emp)
                            <div
                                wire:key="dst-emp-{{ $emp->id }}"
                                class="flex items-center justify-between gap-2 px-3 py-2 text-xs hover:bg-slate-50"
                            >
                                <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5">
                                    <input
                                        type="checkbox"
                                        wire:model.live="selectedRightIds"
                                        value="{{ $emp->id }}"
                                        class="h-3.5 w-3.5 rounded border-slate-300 text-slate-900 focus:ring-slate-900"
                                    />
                                    <div class="min-w-0">
                                        <div class="truncate font-medium text-slate-900">{{ $emp->fullName }}</div>
                                        <div class="truncate text-[11px] tabular-nums text-slate-500">{{ $emp->employeeNumber }}</div>
                                    </div>
                                </label>

                                <div class="flex shrink-0 items-center gap-1">
                                    <flux:button wire:click="openHistory({{ $emp->id }})" variant="ghost" size="xs" icon="clock" title="Ver historial" />
                                    <flux:button wire:click="unassign({{ $emp->id }})" variant="ghost" size="xs" icon="user-minus" title="Desasignar" />
                                </div>
                            </div>
                        @empty
                            <div class="p-4">
                                <x-wfm.empty icon="users" message="Esta unidad aún no tiene colaboradores asignados." />
                            </div>
                        @endforelse
                    </div>
                @endif
            </x-wfm.section>
        </div>
    </div>

    <flux:modal wire:model="showHistoryModal" class="w-full max-w-lg">
        <div class="space-y-4">
            <div class="border-b border-wfm-hairline pb-3">
                <flux:heading size="lg">Historial de Asignaciones</flux:heading>
                @if($selectedEmployee)
                    <p class="type-body-dense mt-0.5 text-slate-500">
                        {{ $selectedEmployee->fullName }} · <span class="tabular-nums">{{ $selectedEmployee->employeeNumber }}</span>
                    </p>
                @endif
            </div>

            @if($history === [])
                <x-wfm.empty icon="clock" message="Sin historial de asignaciones registrado." />
            @else
                <div class="table-wfm-wrap">
                    <div class="touch-scroll overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr>
                                    <th scope="col" class="table-wfm-head-cell text-left">Unidad</th>
                                    <th scope="col" class="table-wfm-head-cell text-left">Desde</th>
                                    <th scope="col" class="table-wfm-head-cell text-left">Hasta</th>
                                    <th scope="col" class="table-wfm-head-cell text-left">Motivo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-wfm-hairline bg-white">
                                @foreach($history as $item)
                                    <tr wire:key="hist-{{ $item->id }}" class="hover:bg-slate-50">
                                        <td class="px-2.5 py-1.5 text-xs font-medium text-slate-900">
                                            {{ $unitLabels[$item->organizationalUnitId] ?? 'Unidad #'.$item->organizationalUnitId }}
                                        </td>
                                        <td class="px-2.5 py-1.5 text-xs tabular-nums text-slate-700">{{ $item->validFrom }}</td>
                                        <td class="px-2.5 py-1.5 text-xs tabular-nums text-slate-700">{{ $item->validUntil ?? 'Vigente' }}</td>
                                        <td class="px-2.5 py-1.5 text-xs text-slate-600">{{ $item->reason ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="flex justify-end border-t border-wfm-hairline pt-3">
                <flux:button type="button" wire:click="$set('showHistoryModal', false)" variant="ghost" size="sm">Cerrar</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
