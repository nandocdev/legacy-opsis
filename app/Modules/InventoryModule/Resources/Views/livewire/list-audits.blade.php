<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">Auditorías físicas</h1>
            <flux:button href="{{ route('inventory.audits.create') }}" variant="primary">Crear auditoría</flux:button>
        </div>
        <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:input wire:model.live="search" label="Buscar" placeholder="Número o nombre de auditoría" />
            <flux:select wire:model.live="status" label="Estado">
                <option value="">Todos</option>
                <option value="draft">Borrador</option>
                <option value="planned">Planificada</option>
                <option value="in_progress">En ejecución</option>
                <option value="under_review">En revisión</option>
                <option value="approved">Aprobada</option>
                <option value="closed">Cerrada</option>
                <option value="cancelled">Cancelada</option>
            </flux:select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Número</th>
                        <th class="px-4 py-2">Nombre</th>
                        <th class="px-4 py-2">Alcance</th>
                        <th class="px-4 py-2">Responsable</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($audits as $audit)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2 font-mono">{{ $audit->audit_number }}</td>
                            <td class="px-4 py-2">{{ $audit->name }}</td>
                            <td class="px-4 py-2">{{ $audit->scope_type }} {{ $audit->scope_unit_name ?? $audit->scope_location_name ?? '' }}</td>
                            <td class="px-4 py-2">{{ $audit->responsible_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $audit->status }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.audits.show', $audit->id) }}" variant="ghost">Ver</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Sin auditorías.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $audits->links() }}</div>
    </div>
</div>
