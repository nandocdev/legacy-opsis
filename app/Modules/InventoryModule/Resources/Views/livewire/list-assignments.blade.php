<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">Asignaciones y custodia</h1>
            <flux:button href="{{ route('inventory.assignments.create') }}" variant="primary">Registrar asignación</flux:button>
        </div>
        <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
            <flux:input wire:model.live="search" label="Buscar" placeholder="Código o descripción del bien" />
            <flux:select wire:model.live="scope" label="Alcance">
                <option value="all">Todas</option>
                <option value="active">Vigentes</option>
                <option value="history">Históricas</option>
            </flux:select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Bien</th>
                        <th class="px-4 py-2">Custodio</th>
                        <th class="px-4 py-2">Unidad / Ubicación</th>
                        <th class="px-4 py-2">Asignada</th>
                        <th class="px-4 py-2">Estado</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2 font-mono">{{ $assignment->asset_code }}</td>
                            <td class="px-4 py-2">{{ $assignment->custodian_employee_name ?? $assignment->custodian_unit_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $assignment->organizational_unit_name ?? '—' }} / {{ $assignment->location_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ \Carbon\Carbon::parse($assignment->assigned_at)->format('Y-m-d') }}</td>
                            <td class="px-4 py-2">{{ $assignment->ended_at ? 'Cerrada' : 'Vigente' }}</td>
                            <td class="px-4 py-2 text-right">
                                <flux:link href="{{ route('inventory.assignments.show', $assignment->id) }}" variant="ghost">Ver</flux:link>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Sin asignaciones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $assignments->links() }}</div>
    </div>
</div>
