<div class="container mx-auto px-4 py-8 max-w-3xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.assignments.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">Asignación #{{ $assignment->id }}</h1>
            </div>
            @if($assignment->ended_at === null)
                <flux:button href="{{ route('inventory.assignments.return', $assignment->asset_id) }}" variant="ghost">Registrar devolución</flux:button>
            @endif
        </div>
        <div class="p-4 grid grid-cols-2 gap-4 text-sm">
            <div><span class="text-slate-500">Bien:</span> {{ $detail->asset_code }} — {{ $detail->asset_description }}</div>
            <div><span class="text-slate-500">Estado:</span> {{ $assignment->ended_at ? 'Cerrada' : 'Vigente' }}</div>
            <div><span class="text-slate-500">Custodio:</span> {{ $detail->custodian_employee_name ?? $detail->custodian_unit_name ?? '—' }}</div>
            <div><span class="text-slate-500">Adscripción:</span> {{ $detail->organizational_unit_name ?? '—' }}</div>
            <div><span class="text-slate-500">Ubicación:</span> {{ $detail->location_name ?? '—' }}</div>
            <div><span class="text-slate-500">Asignada por:</span> {{ $detail->assigned_by_name ?? '—' }}</div>
            <div><span class="text-slate-500">Asignada el:</span> {{ $assignment->assigned_at?->format('Y-m-d H:i') }}</div>
            <div><span class="text-slate-500">Devuelta el:</span> {{ $assignment->ended_at?->format('Y-m-d H:i') ?? '—' }}</div>
            <div><span class="text-slate-500">Condición entrega:</span> {{ $assignment->condition_at_assignment ?? '—' }}</div>
            <div><span class="text-slate-500">Condición retorno:</span> {{ $assignment->condition_at_return ?? '—' }}</div>
        </div>
        @if($assignment->end_reason || $assignment->observations)
            <div class="p-4 border-t border-slate-200 text-sm space-y-2">
                @if($assignment->end_reason)<div><span class="text-slate-500">Motivo de cierre:</span> {{ $assignment->end_reason }}</div>@endif
                @if($assignment->observations)<div><span class="text-slate-500">Observaciones:</span> {{ $assignment->observations }}</div>@endif
            </div>
        @endif
    </div>
</div>
