<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assets.index') }}" variant="ghost">← Inventario</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">Marcas</h1>
            </div>
            <flux:button href="{{ route('inventory.brands.create') }}" variant="primary">Nueva marca</flux:button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Nombre</th>
                        <th class="px-4 py-2">Descripción</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($brands as $brand)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2">{{ $brand->name }}</td>
                            <td class="px-4 py-2">{{ $brand->description ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $brand->is_active ? 'Activa' : 'Inactiva' }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.brands.edit', $brand) }}" variant="ghost">Editar</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Sin marcas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $brands->links() }}</div>
    </div>
</div>
