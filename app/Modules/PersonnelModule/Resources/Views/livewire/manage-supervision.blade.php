<div class="space-y-6">
    <x-wfm.page-header title="Supervisión de Personal" description="Administra las relaciones directas de supervisión independientes del organigrama institucional.">
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Buscar empleado..." class="!w-64" />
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
            <x-wfm.section title="Empleados ({{ count($employees) }})">
                <div class="max-h-[520px] overflow-y-auto divide-y divide-slate-200">
                    @forelse($employees as $emp)
                        <div
                            wire:key="emp-sup-{{ $emp->id }}"
                            class="flex items-center justify-between py-2.5 px-2 hover:bg-slate-50 {{ $selectedEmployeeId === $emp->id ? 'bg-slate-100' : '' }}"
                        >
                            <div>
                                <div class="font-medium text-slate-900">{{ $emp->fullName }}</div>
                                <div class="text-xs text-slate-500">{{ $emp->employeeNumber }}</div>
                            </div>
                            <flux:button wire:click="selectEmployee({{ $emp->id }})" size="sm" variant="ghost">Supervisión</flux:button>
                        </div>
                    @empty
                        <x-wfm.empty icon="user-group" message="No se encontraron empleados." />
                    @endforelse
                </div>
            </x-wfm.section>
        </div>

        <div>
            <x-wfm.section title="Supervisor e Historial">
                @if($selectedEmployeeId === null)
                    <x-wfm.empty icon="users" message="Selecciona un empleado para gestionar su supervisor." />
                @else
                    <form wire:submit="assignSupervisor" class="space-y-4">
                        <flux:select wire:model="supervisorEmployeeId" label="Supervisor Directo" required>
                            <flux:select.option value="">Seleccionar supervisor...</flux:select.option>
                            @foreach($supervisors as $sup)
                                @if($sup->id !== $selectedEmployeeId)
                                    <flux:select.option value="{{ $sup->id }}">{{ $sup->fullName }} ({{ $sup->employeeNumber }})</flux:select.option>
                                @endif
                            @endforeach
                        </flux:select>

                        <flux:input wire:model="validFrom" type="date" label="Fecha de vigencia" required />

                        <div class="flex gap-2">
                            <flux:button type="submit" variant="primary" class="flex-1">Asignar Supervisor</flux:button>
                            <flux:button type="button" wire:click="removeSupervisor" variant="ghost">Retirar</flux:button>
                        </div>
                    </form>

                    <div class="mt-6 border-t border-slate-200 pt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Historial de Supervisión</h4>
                        <div class="space-y-2 text-xs">
                            @forelse($history as $item)
                                <div wire:key="sup-hist-{{ $item->id }}" class="rounded-md border border-slate-200 p-2">
                                    <div class="font-medium text-slate-900">{{ $item->supervisorName ?: "Empleado #{$item->supervisorEmployeeId}" }}</div>
                                    <div class="text-slate-500">{{ $item->validFrom }} → {{ $item->validUntil ?? 'Vigente' }}</div>
                                </div>
                            @empty
                                <p class="text-slate-500">Sin supervisor registrado.</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </x-wfm.section>
        </div>
    </div>
</div>
