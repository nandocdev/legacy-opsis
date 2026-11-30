<div class="space-y-4">
    @php
        $unit = $detail->unit;
    @endphp

    <x-wfm.page-header :title="$unit->name" :description="'Código: '.$unit->code.' · '.$unit->typeLabel">
        <x-slot:actions>
            <flux:button href="{{ route('organization.structure') }}" variant="ghost" size="sm" icon="arrow-left" wire:navigate>Volver a Estructura</flux:button>
            @can('update', \App\Modules\OrganizationModule\Models\OrganizationalUnit::class)
                @if($unit->isActive)
                    <flux:button wire:click="deactivate" variant="danger" size="sm" icon="pause-circle">Desactivar</flux:button>
                @else
                    <flux:button wire:click="activate" variant="primary" size="sm" icon="play-circle">Activar</flux:button>
                @endif
            @endcan
        </x-slot:actions>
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

    @if($detail->ancestors !== [])
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <span>Ruta jerárquica:</span>
            @foreach($detail->ancestors as $ancestor)
                <a href="{{ route('organization.unit-detail', $ancestor->id) }}" wire:navigate class="hover:text-slate-900 hover:underline">
                    {{ $ancestor->name }}
                </a>
                <span>/</span>
            @endforeach
            <span class="font-semibold text-slate-900">{{ $unit->name }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <x-wfm.section title="Información General">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Código</dt>
                        <dd class="mt-1 font-mono text-slate-900">{{ $unit->code }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipo</dt>
                        <dd class="mt-1"><flux:badge size="sm" color="zinc">{{ $unit->typeLabel }}</flux:badge></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estado</dt>
                        <dd class="mt-1">
                            <x-wfm.agent-status
                                :status="$unit->isActive ? 'available' : 'offline'"
                                :label="$unit->isActive ? 'Activa' : 'Inactiva'"
                                size="xs"
                            />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unidad Superior</dt>
                        <dd class="mt-1 text-slate-900">
                            @if($detail->parent)
                                <a href="{{ route('organization.unit-detail', $detail->parent->id) }}" wire:navigate class="hover:underline">
                                    {{ $detail->parent->code }} · {{ $detail->parent->name }}
                                </a>
                            @else
                                <span class="text-slate-500">Nivel Raíz</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Descripción</dt>
                        <dd class="mt-1 text-slate-700">{{ $unit->description ?: '—' }}</dd>
                    </div>
                </dl>
            </x-wfm.section>

            <x-wfm.section title="Responsable de la Unidad">
                @if($currentResponsible)
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-base font-semibold text-slate-900">{{ $currentResponsible->employeeFullName }}</span>
                                <flux:badge size="sm" color="green">Vigente</flux:badge>
                            </div>
                            <div class="mt-1 text-xs text-slate-600">
                                <span class="font-mono">{{ $currentResponsible->employeeNumber }}</span>
                                @if($currentResponsible->employeeEmail !== '')
                                    · {{ $currentResponsible->employeeEmail }}
                                @endif
                            </div>
                            <div class="mt-1 text-xs text-slate-500">
                                Desde {{ $currentResponsible->validFrom }}
                                @if($currentResponsible->validUntil)
                                    hasta {{ $currentResponsible->validUntil }}
                                @endif
                                @if($currentResponsible->reason)
                                    · {{ $currentResponsible->reason }}
                                @endif
                            </div>
                        </div>
                        @if($unit->isActive)
                            @can('assign', \App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility::class)
                                <div class="flex items-center gap-2">
                                    <flux:button wire:click="openChangeModal" variant="ghost" size="sm" icon="arrows-right-left">
                                        Cambiar Responsable
                                    </flux:button>
                                    <flux:button wire:click="openEndModal" variant="danger" size="sm" icon="x-circle">
                                        Finalizar
                                    </flux:button>
                                </div>
                            @endcan
                        @endif
                    </div>
                @else
                    @php
                        $futureResponsible = collect($responsibilityHistory)->firstWhere('status', 'future');
                    @endphp
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1">
                            @if(!$unit->isActive)
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <flux:icon name="pause-circle" class="size-4 text-slate-400" />
                                    <span>Unidad inactiva — no cuenta con responsable operativo vigente.</span>
                                </div>
                            @else
                                <div class="flex items-center gap-2 text-sm text-amber-700">
                                    <flux:icon name="exclamation-triangle" class="size-4 text-amber-500" />
                                    <span>Esta unidad no tiene un responsable vigente asignado.</span>
                                </div>
                            @endif
                            @if($futureResponsible)
                                <div class="flex items-center gap-2 text-xs text-blue-700">
                                    <flux:badge size="sm" color="blue">Futuro</flux:badge>
                                    <span>Nombramiento programado: {{ $futureResponsible->employeeFullName }} (desde {{ $futureResponsible->validFrom }})</span>
                                </div>
                            @endif
                        </div>
                        @if($unit->isActive)
                            @can('assign', \App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility::class)
                                <flux:button wire:click="openAssignModal" variant="primary" size="sm" icon="user-plus">
                                    Asignar Responsable
                                </flux:button>
                            @endcan
                        @endif
                    </div>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Historial de Responsables ({{ count($responsibilityHistory) }})">
                @if($responsibilityHistory === [])
                    <x-wfm.empty icon="users" message="No hay nombramientos registrados para esta unidad." />
                @else
                    <div class="table-wfm-wrap">
                        <div class="touch-scroll overflow-x-auto">
                            <table class="w-full border-collapse">
                                <thead>
                                    <tr>
                                        <th scope="col" class="table-wfm-head-cell text-left">Empleado</th>
                                        <th scope="col" class="table-wfm-head-cell text-left">Desde</th>
                                        <th scope="col" class="table-wfm-head-cell text-left">Hasta</th>
                                        <th scope="col" class="table-wfm-head-cell text-left">Estado</th>
                                        <th scope="col" class="table-wfm-head-cell text-left">Motivo</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-wfm-hairline bg-white">
                                    @foreach($responsibilityHistory as $item)
                                        <tr wire:key="resp-hist-{{ $item->id }}" class="hover:bg-slate-50 transition-colors">
                                            <td class="px-2.5 py-1.5 text-xs">
                                                <div class="font-medium text-slate-900">{{ $item->employeeFullName }}</div>
                                                @if($item->employeeNumber !== '')
                                                    <div class="text-[11px] tabular-nums text-slate-500">{{ $item->employeeNumber }}</div>
                                                @endif
                                            </td>
                                            <td class="px-2.5 py-1.5 text-xs tabular-nums text-slate-700">{{ $item->validFrom }}</td>
                                            <td class="px-2.5 py-1.5 text-xs tabular-nums text-slate-700">{{ $item->validUntil ?? 'Vigente' }}</td>
                                            <td class="px-2.5 py-1.5">
                                                @if($item->status === 'current')
                                                    <flux:badge size="sm" color="green">Vigente</flux:badge>
                                                @elseif($item->status === 'future')
                                                    <flux:badge size="sm" color="blue">Futuro</flux:badge>
                                                @else
                                                    <flux:badge size="sm" color="zinc">Vencido</flux:badge>
                                                @endif
                                            </td>
                                            <td class="px-2.5 py-1.5 text-xs text-slate-600">{{ $item->reason ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </x-wfm.section>

            <x-wfm.section title="Unidades Dependientes Directas ({{ count($detail->children) }})">
                @if($detail->children === [])
                    <x-wfm.empty icon="building-office-2" message="Esta unidad no tiene unidades dependientes directas." />
                @else
                    <div class="divide-y divide-slate-200">
                        @foreach($detail->children as $child)
                            <div wire:key="child-{{ $child->id }}" class="flex items-center justify-between py-2.5 text-sm">
                                <div>
                                    <a href="{{ route('organization.unit-detail', $child->id) }}" wire:navigate class="font-medium text-slate-900 hover:underline">
                                        {{ $child->name }}
                                    </a>
                                    <span class="ml-2 font-mono text-xs text-slate-500">{{ $child->code }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <flux:badge size="sm" color="zinc">{{ $child->typeLabel }}</flux:badge>
                                    <x-wfm.agent-status
                                        :status="$child->isActive ? 'available' : 'offline'"
                                        :label="$child->isActive ? 'Activa' : 'Inactiva'"
                                        size="xs"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-wfm.section>
        </div>

        <div class="space-y-6">
            <x-wfm.section title="Indicadores y Auditoría">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Descendientes</dt>
                        <dd class="mt-1 text-xl font-bold text-slate-900">{{ $detail->descendantCount }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dotación de Personal</dt>
                        <dd class="mt-1 text-xs text-slate-500">
                            @if($headcount->available)
                                Directos: {{ $headcount->directCount }} · Subárbol: {{ $headcount->subtreeCount }}
                            @else
                                {{ $headcount->reason }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Creado</dt>
                        <dd class="mt-1 text-slate-700">{{ $detail->createdAt ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Última Actualización</dt>
                        <dd class="mt-1 text-slate-700">{{ $detail->updatedAt ?? '—' }}</dd>
                    </div>
                </dl>
            </x-wfm.section>
        </div>
    </div>

    <flux:modal wire:model="showResponsibilityModal" class="w-full max-w-md">
        <form wire:submit="saveResponsibility" class="space-y-4">
            <flux:heading size="lg">
                @if($responsibilityMode === 'end')
                    Finalizar Responsabilidad
                @elseif($responsibilityMode === 'change')
                    Cambiar Responsable
                @else
                    Asignar Responsable
                @endif
            </flux:heading>

            @if($responsibilityError !== '')
                <flux:callout variant="danger" icon="exclamation-triangle">
                    {{ $responsibilityError }}
                </flux:callout>
            @endif

            @if($responsibilityMode !== 'end')
                <flux:select wire:model="selectedEmployeeId" label="Empleado Responsable" placeholder="Selecciona un empleado activo...">
                    <flux:select.option value="">Selecciona un empleado activo...</flux:select.option>
                    @foreach($activeEmployees as $emp)
                        <flux:select.option value="{{ $emp->id }}">
                            {{ $emp->employeeNumber }} · {{ $emp->fullName }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="validFrom" type="date" label="Vigente desde" />

                @if($responsibilityMode === 'assign')
                    <flux:input wire:model="validUntil" type="date" label="Vigente hasta (opcional)" />
                @endif
            @else
                <flux:input wire:model="validUntil" type="date" label="Fecha de finalización" />
            @endif

            <flux:input wire:model="responsibilityReason" label="Motivo / Resolución (opcional)" placeholder="Ej. Nombramiento operativo" />

            <div class="flex justify-end gap-3 pt-2">
                <flux:button type="button" wire:click="$set('showResponsibilityModal', false)" variant="ghost">Cancelar</flux:button>
                <flux:button type="submit" variant="{{ $responsibilityMode === 'end' ? 'danger' : 'primary' }}">
                    Confirmar
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
