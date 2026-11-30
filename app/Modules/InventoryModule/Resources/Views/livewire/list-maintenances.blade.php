<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">Mantenimiento patrimonial</h1>
            <flux:button href="{{ route('inventory.maintenance.create') }}" variant="primary">Registrar mantenimiento</flux:button>
        </div>
        <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
            <flux:input wire:model.live="search" label="Buscar" placeholder="Número, código o descripción del bien" />
            <flux:select wire:model.live="status" label="Estado">
                <option value="">Todos</option>
                <option value="requested">Solicitado</option>
                <option value="scheduled">Programado</option>
                <option value="received">Recibido</option>
                <option value="in_progress">En ejecución</option>
                <option value="completed">Completado</option>
                <option value="closed">Cerrado</option>
                <option value="cancelled">Cancelado</option>
            </flux:select>
            <flux:select wire:model.live="maintenance_type" label="Tipo">
                <option value="">Todos</option>
                <option value="preventive">Preventivo</option>
                <option value="corrective">Correctivo</option>
            </flux:select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Número</th>
                        <th class="px-4 py-2">Bien</th>
                        <th class="px-4 py-2">Tipo</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2">Prioridad</th>
                        <th class="px-4 py-2">Solicitado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($maintenances as $maintenance)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2 font-mono">{{ $maintenance->maintenance_number }}</td>
                            <td class="px-4 py-2 font-mono">{{ $maintenance->asset_code }}</td>
                            <td class="px-4 py-2">{{ $maintenance->maintenance_type }}</td>
                            <td class="px-4 py-2">{{ $maintenance->status }}</td>
                            <td class="px-4 py-2">{{ $maintenance->priority }}</td>
                            <td class="px-4 py-2">{{ \Carbon\Carbon::parse($maintenance->requested_at)->format('Y-m-d') }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.maintenance.show', $maintenance->id) }}" variant="ghost">Ver</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Sin mantenimientos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $maintenances->links() }}</div>
    </div>
</div>
