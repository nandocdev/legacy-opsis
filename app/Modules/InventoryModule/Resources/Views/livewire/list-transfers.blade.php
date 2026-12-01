<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">Transferencias patrimoniales</h1>
            <flux:button href="{{ route('inventory.transfers.create') }}" variant="primary">Solicitar transferencia</flux:button>
        </div>
        <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:input wire:model.live="search" label="Buscar" placeholder="Número, código o descripción del bien" />
            <flux:select wire:model.live="status" label="Estado">
                <option value="">Todos</option>
                <option value="pending">Pendiente</option>
                <option value="approved">Aprobada</option>
                <option value="executed">Ejecutada</option>
                <option value="rejected">Rechazada</option>
                <option value="cancelled">Cancelada</option>
            </flux:select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Número</th>
                        <th class="px-4 py-2">Bien</th>
                        <th class="px-4 py-2">Destino</th>
                        <th class="px-4 py-2">Solicitante</th>
                        <th class="px-4 py-2">Fecha</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $transfer)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2 font-mono">{{ $transfer->transfer_number }}</td>
                            <td class="px-4 py-2 font-mono">{{ $transfer->asset_code }}</td>
                            <td class="px-4 py-2">{{ $transfer->destination_unit_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $transfer->requested_by_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ \Carbon\Carbon::parse($transfer->requested_at)->format('Y-m-d') }}</td>
                            <td class="px-4 py-2">{{ $transfer->status }}{{ $transfer->requires_approval ? ' · con aprobación' : '' }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.transfers.show', $transfer->id) }}" variant="ghost">Ver</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Sin transferencias.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $transfers->links() }}</div>
    </div>
</div>
