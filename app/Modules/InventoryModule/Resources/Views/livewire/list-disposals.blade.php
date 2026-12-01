<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">Disposición y baja patrimonial</h1>
            <flux:button href="{{ route('inventory.disposals.create') }}" variant="primary">Solicitar baja</flux:button>
        </div>
        <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
            <flux:input wire:model.live="search" label="Buscar" placeholder="Número, código o descripción" />
            <flux:select wire:model.live="status" label="Estado">
                <option value="">Todos</option>
                <option value="draft">Borrador</option>
                <option value="pending_review">Pendiente de revisión</option>
                <option value="under_review">En evaluación</option>
                <option value="approved">Aprobada</option>
                <option value="rejected">Rechazada</option>
                <option value="executed">Ejecutada</option>
                <option value="cancelled">Cancelada</option>
            </flux:select>
            <flux:select wire:model.live="reason" label="Motivo">
                <option value="">Todos</option>
                <option value="irreparable">Irreparable</option>
                <option value="obsolete">Obsoleto</option>
                <option value="surplus">Excedente</option>
                <option value="lost">Extraviado</option>
                <option value="stolen">Sustraído</option>
                <option value="destroyed">Destruido</option>
                <option value="damaged">Dañado</option>
                <option value="other">Otro</option>
            </flux:select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Número</th>
                        <th class="px-4 py-2">Bien</th>
                        <th class="px-4 py-2">Motivo</th>
                        <th class="px-4 py-2">Método</th>
                        <th class="px-4 py-2">Solicitante</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($disposals as $disposal)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2 font-mono">{{ $disposal->disposal_number }}</td>
                            <td class="px-4 py-2 font-mono">{{ $disposal->asset_code }}</td>
                            <td class="px-4 py-2">{{ $disposal->reason }}</td>
                            <td class="px-4 py-2">{{ $disposal->method }}</td>
                            <td class="px-4 py-2">{{ $disposal->requested_by_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $disposal->status }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.disposals.show', $disposal->id) }}" variant="ghost">Ver</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Sin disposiciones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $disposals->links() }}</div>
    </div>
</div>
