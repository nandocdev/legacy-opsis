<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">Bienes patrimoniales</h1>
            <flux:button href="{{ route('inventory.assets.create') }}" variant="primary">Registrar bien</flux:button>
        </div>
        <div class="p-4 grid grid-cols-1 md:grid-cols-4 gap-4">
            <flux:input wire:model.live="search" label="Buscar" placeholder="Código, placa, descripción, serie" />
            <flux:select wire:model.live="status" label="Estado">
                <option value="">Todos</option>
                <option value="available">Disponible</option>
                <option value="assigned">Asignado</option>
                <option value="in_maintenance">En mantenimiento</option>
                <option value="damaged">Dañado</option>
                <option value="lost">Extraviado</option>
                <option value="retired">Baja</option>
            </flux:select>
            <flux:select wire:model.live="category_id" label="Categoría">
                <option value="">Todas</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="location_id" label="Ubicación">
                <option value="">Todas</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}">{{ $location->name }}</option>
                @endforeach
            </flux:select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Código</th>
                        <th class="px-4 py-2">Descripción</th>
                        <th class="px-4 py-2">Categoría</th>
                        <th class="px-4 py-2">Ubicación</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2">Condición</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2 font-mono">{{ $asset->code }}</td>
                            <td class="px-4 py-2">{{ $asset->description }}</td>
                            <td class="px-4 py-2">{{ $asset->category->name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $asset->location->name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $asset->status->label() }}</td>
                            <td class="px-4 py-2">{{ $asset->condition->label() }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.assets.show', $asset) }}" variant="ghost">Ver</flux:link>
                                <flux:link href="{{ route('inventory.assets.edit', $asset) }}" variant="ghost">Editar</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Sin bienes registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $assets->links() }}</div>
    </div>
</div>
