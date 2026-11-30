<div class="container mx-auto px-4 py-8 max-w-3xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assets.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">{{ $asset->code }}</h1>
            </div>
            <flux:button href="{{ route('inventory.assets.edit', $asset) }}" variant="ghost">Editar</flux:button>
        </div>
        <div class="p-4 grid grid-cols-2 gap-4 text-sm">
            <div><span class="text-slate-500">Descripción:</span> {{ $asset->description }}</div>
            <div><span class="text-slate-500">Núm. patrimonial:</span> {{ $asset->asset_number ?? '—' }}</div>
            <div><span class="text-slate-500">Categoría:</span> {{ $asset->category->name ?? '—' }}</div>
            <div><span class="text-slate-500">Marca/Modelo:</span> {{ $asset->brand->name ?? '—' }} {{ $asset->model ?? '' }}</div>
            <div><span class="text-slate-500">Serie:</span> {{ $asset->serial_number ?? '—' }}</div>
            <div><span class="text-slate-500">Unidad:</span> {{ $asset->organizationalUnit->name ?? '—' }}</div>
            <div><span class="text-slate-500">Ubicación:</span> {{ $asset->location->name ?? '—' }}</div>
            <div><span class="text-slate-500">Estado:</span> {{ $asset->status->label() }}</div>
            <div><span class="text-slate-500">Condición:</span> {{ $asset->condition->label() }}</div>
        </div>
        <div class="p-4 border-t border-slate-200">
            <h2 class="font-semibold mb-2">Historial de custodia</h2>
            @forelse($assignments as $assignment)
                <div class="text-sm border-t border-slate-100 py-2 flex justify-between">
                    <span>{{ $assignment->custodian_employee_name ?? $assignment->custodian_unit_name ?? '—' }} — {{ $assignment->ended_at ? 'Cerrada' : 'Vigente' }}</span>
                    <span class="text-slate-500">{{ \Carbon\Carbon::parse($assignment->assigned_at)->format('Y-m-d') }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Sin asignaciones.</p>
            @endforelse
        </div>
        <div class="p-4 border-t border-slate-200">
            <h2 class="font-semibold mb-2">Historial de transferencias</h2>
            @forelse($transfers as $transfer)
                <div class="text-sm border-t border-slate-100 py-2 flex justify-between">
                    <span>{{ $transfer->transfer_number }} → {{ $transfer->destination_unit_name ?? '—' }} ({{ $transfer->status }})</span>
                    <span class="text-slate-500">{{ \Carbon\Carbon::parse($transfer->requested_at)->format('Y-m-d') }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Sin transferencias.</p>
            @endforelse
        </div>
        <div class="p-4 border-t border-slate-200">
            <h2 class="font-semibold mb-2">Historial de mantenimiento</h2>
            @forelse($maintenances as $maintenance)
                <div class="text-sm border-t border-slate-100 py-2 flex justify-between">
                    <span>{{ $maintenance->maintenance_number }} — {{ $maintenance->maintenance_type }} ({{ $maintenance->status }})</span>
                    <span class="text-slate-500">{{ \Carbon\Carbon::parse($maintenance->requested_at)->format('Y-m-d') }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Sin mantenimientos.</p>
            @endforelse
        </div>
        <div class="p-4 border-t border-slate-200">
            <h2 class="font-semibold mb-2">Historial de auditorías</h2>
            @forelse($audits as $entry)
                <div class="text-sm border-t border-slate-100 py-2 flex justify-between">
                    <span>{{ $entry->audit_number }} — {{ $entry->result }} ({{ $entry->resolution_status }})</span>
                    <span class="text-slate-500">{{ $entry->verified_at ? \Carbon\Carbon::parse($entry->verified_at)->format('Y-m-d') : '—' }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Sin auditorías.</p>
            @endforelse
        </div>
        <div class="p-4 border-t border-slate-200">
            <h2 class="font-semibold mb-2">Historial de movimientos</h2>
            @forelse($asset->movements as $movement)
                <div class="text-sm border-t border-slate-100 py-2 flex justify-between">
                    <span>{{ $movement->movement_type->label() }} — {{ $movement->description }}</span>
                    <span class="text-slate-500">{{ $movement->occurred_at?->format('Y-m-d H:i') }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Sin movimientos.</p>
            @endforelse
        </div>
    </div>
</div>
