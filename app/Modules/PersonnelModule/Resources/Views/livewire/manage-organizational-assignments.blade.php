<div class="space-y-6">
    <x-wfm.page-header title="Asignaciones Organizacionales" description="Gestiona la pertenencia organizacional vigente y el historial de traslados de cada empleado.">
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Buscar empleado por nombre o código..." class="!w-64" />
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('success'))
        <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
    @endif

    @if($errorMessage !== '')
        <flux:callout variant="danger" icon="exclamation-triangle">{{ $errorMessage }}</flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-wfm.section title="Empleados Activos ({{ count($employees) }})">
                <div class="max-h-[520px] overflow-y-auto divide-y divide-slate-200">
                    @forelse($employees as $emp)
                        <div
                            wire:key="emp-org-{{ $emp->id }}"
                            class="flex items-center justify-between py-2.5 px-2 hover:bg-slate-50 {{ $selectedEmployeeId === $emp->id ? 'bg-slate-100' : '' }}"
                        >
                            <div>
                                <div class="font-medium text-slate-900">{{ $emp->fullName }}</div>
                                <div class="text-xs text-slate-500">{{ $emp->employeeNumber }} · Unidad ID: {{ $emp->organizationalUnitId ?? 'Sin asignar' }}</div>
                            </div>
                            <flux:button wire:click="selectEmployee({{ $emp->id }})" size="sm" variant="ghost">Gestionar</flux:button>
                        </div>
                    @empty
                        <x-wfm.empty icon="user-group" message="No se encontraron empleados." />
                    @endforelse
                </div>
            </x-wfm.section>
        </div>

        <div>
            <x-wfm.section title="Transferencia e Historial">
                @if($selectedEmployeeId === null)
                    <x-wfm.empty icon="arrows-right-left" message="Selecciona un empleado para gestionar su unidad organizacional." />
                @else
                    <form wire:submit="transfer" class="space-y-4">
                        <flux:select wire:model="targetUnitId" label="Unidad Organizacional Destino" required>
                            <flux:select.option value="">Seleccionar unidad...</flux:select.option>
                            @foreach($units as $u)
                                <flux:select.option value="{{ $u['id'] }}">{{ $u['label'] }}</flux:select.option>
                            @endforeach
                        </flux:select>

                        <flux:input wire:model="validFrom" type="date" label="Fecha de vigencia" required />
                        <flux:textarea wire:model="reason" label="Motivo del traslado" rows="2" />

                        <flux:button type="submit" variant="primary" class="w-full">Aplicar Transferencia</flux:button>
                    </form>

                    <div class="mt-6 border-t border-slate-200 pt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Historial de Asignaciones</h4>
                        <div class="space-y-2 text-xs">
                            @forelse($history as $item)
                                <div wire:key="hist-{{ $item->id }}" class="rounded-md border border-slate-200 p-2">
                                    <div class="font-medium text-slate-900">Unidad #{{ $item->organizationalUnitId }}</div>
                                    <div class="text-slate-500">
                                        {{ $item->validFrom }} → {{ $item->validUntil ?? 'Vigente' }}
                                    </div>
                                    @if($item->reason)
                                        <div class="mt-1 text-slate-600">{{ $item->reason }}</div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-slate-500">Sin historial registrado.</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </x-wfm.section>
        </div>
    </div>
</div>
