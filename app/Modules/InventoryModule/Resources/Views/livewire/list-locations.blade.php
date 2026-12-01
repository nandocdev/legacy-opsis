<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assets.index') }}" variant="ghost">← Inventario</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">Ubicaciones</h1>
            </div>
            <flux:button href="{{ route('inventory.locations.create') }}" variant="primary">Nueva ubicación</flux:button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Código</th>
                        <th class="px-4 py-2">Nombre</th>
                        <th class="px-4 py-2">Tipo</th>
                        <th class="px-4 py-2">Padre</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($locations as $location)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2 font-mono">{{ $location->code }}</td>
                            <td class="px-4 py-2">{{ $location->name }}</td>
                            <td class="px-4 py-2">{{ $location->location_type->label() }}</td>
                            <td class="px-4 py-2">{{ $location->parent->name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $location->is_active ? 'Activa' : 'Inactiva' }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.locations.edit', $location) }}" variant="ghost">Editar</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Sin ubicaciones registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $locations->links() }}</div>
    </div>
</div>
