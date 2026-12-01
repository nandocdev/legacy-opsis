<div class="space-y-6">
    <x-wfm.page-header :title="$asset->code" :description="$asset->description">
        <x-slot:actions>
            <flux:button href="{{ route('inventory.assets.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @if($asset->status->value !== 'retired')
                <flux:button href="{{ route('inventory.assets.edit', $asset) }}" variant="primary" icon="pencil-square" wire:navigate>Editar</flux:button>
            @endif
        </x-slot:actions>
    </x-wfm.page-header>

    @if($asset->status->value === 'retired')
        <flux:callout variant="danger" icon="exclamation-triangle">Bien retirado del inventario operativo. Solo se permite consulta histórica.</flux:callout>
    @endif

    <x-wfm.section title="Identificación patrimonial">
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-3 text-xs">
            <div><dt class="text-slate-500">Código</dt><dd class="font-mono font-medium text-slate-900">{{ $asset->code }}</dd></div>
            <div><dt class="text-slate-500">Núm. patrimonial</dt><dd class="font-mono text-slate-900">{{ $asset->asset_number ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Serie</dt><dd class="font-mono text-slate-900">{{ $asset->serial_number ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Categoría</dt><dd class="font-medium text-slate-900">{{ $asset->category->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Marca / Modelo</dt><dd class="font-medium text-slate-900">{{ $asset->brand->name ?? '—' }} {{ $asset->model ?? '' }}</dd></div>
            <div class="flex items-center gap-2">
                <div><dt class="text-slate-500">Estado</dt><dd class="mt-0.5"><flux:badge size="sm" color="{{ match($asset->status->value) { 'available' => 'green', 'assigned' => 'blue', 'in_maintenance' => 'amber', 'damaged' => 'red', 'lost' => 'zinc', 'retired' => 'zinc', default => 'zinc' } }}">{{ $asset->status->label() }}</flux:badge></dd></div>
                <div><dt class="text-slate-500">Condición</dt><dd class="mt-0.5"><flux:badge size="sm" color="{{ match($asset->condition->value) { 'new' => 'green', 'good' => 'green', 'fair' => 'amber', 'poor' => 'red', 'unserviceable' => 'red', default => 'zinc' } }}">{{ $asset->condition->label() }}</flux:badge></dd></div>
            </div>
            <div><dt class="text-slate-500">Unidad organizativa</dt><dd class="font-medium text-slate-900">{{ $asset->organizationalUnit->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Ubicación física</dt><dd class="font-medium text-slate-900">{{ $asset->location->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Custodio actual</dt><dd class="font-medium text-slate-900">{{ $this->activeAssignment?->custodian_employee_name ?? $this->activeAssignment?->custodian_unit_name ?? '—' }}</dd></div>
        </dl>
    </x-wfm.section>

    <x-wfm.section :title="'Historial de custodia (' . $assignments->total() . ')'">
        <x-wfm.table :headers="[
            ['label' => 'Custodio'],
            ['label' => 'Asignada'],
            ['label' => 'Devuelta'],
            ['label' => 'Estado'],
        ]" :loading="false" empty="Sin asignaciones registradas.">
            @forelse($assignments as $assignment)
                <flux:table.row :key="'assignment-' . $assignment->id">
                    <flux:table.cell class="text-xs">{{ $assignment->custodian_employee_name ?? $assignment->custodian_unit_name ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ \Carbon\Carbon::parse($assignment->assigned_at)->format('Y-m-d') }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $assignment->ended_at ? \Carbon\Carbon::parse($assignment->ended_at)->format('Y-m-d') : '—' }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="{{ $assignment->ended_at ? 'zinc' : 'green' }}">{{ $assignment->ended_at ? 'Cerrada' : 'Vigente' }}</flux:badge></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4"><x-wfm.empty icon="user-group" message="Sin asignaciones registradas." /></flux:table.cell></flux:table.row>
            @endforelse
        </x-wfm.table>
        <div class="mt-4">{{ $assignments->links() }}</div>
    </x-wfm.section>

    <x-wfm.section :title="'Historial de transferencias (' . $transfers->total() . ')'">
        <x-wfm.table :headers="[
            ['label' => 'Número'],
            ['label' => 'Destino'],
            ['label' => 'Fecha'],
            ['label' => 'Estado'],
        ]" :loading="false" empty="Sin transferencias registradas.">
            @forelse($transfers as $transfer)
                <flux:table.row :key="'transfer-' . $transfer->id">
                    <flux:table.cell class="text-xs font-mono">{{ $transfer->transfer_number }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $transfer->destination_unit_name ?? '—' }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ \Carbon\Carbon::parse($transfer->requested_at)->format('Y-m-d') }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="{{ match($transfer->status) { 'pending' => 'amber', 'approved' => 'blue', 'executed' => 'green', 'rejected' => 'red', 'cancelled' => 'zinc', default => 'zinc' } }}">{{ $transfer->status }}</flux:badge></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4"><x-wfm.empty icon="arrows-right-left" message="Sin transferencias registradas." /></flux:table.cell></flux:table.row>
            @endforelse
        </x-wfm.table>
        <div class="mt-4">{{ $transfers->links() }}</div>
    </x-wfm.section>

    <x-wfm.section :title="'Historial de mantenimiento (' . $maintenances->total() . ')'">
        <x-wfm.table :headers="[
            ['label' => 'Número'],
            ['label' => 'Tipo'],
            ['label' => 'Fecha'],
            ['label' => 'Estado'],
        ]" :loading="false" empty="Sin mantenimientos registrados.">
            @forelse($maintenances as $maintenance)
                <flux:table.row :key="'maintenance-' . $maintenance->id">
                    <flux:table.cell class="text-xs font-mono">{{ $maintenance->maintenance_number }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $maintenance->maintenance_type }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ \Carbon\Carbon::parse($maintenance->requested_at)->format('Y-m-d') }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="{{ match($maintenance->status) { 'requested' => 'zinc', 'scheduled' => 'zinc', 'received' => 'blue', 'in_progress' => 'amber', 'completed' => 'green', 'closed' => 'green', 'cancelled' => 'zinc', default => 'zinc' } }}">{{ $maintenance->status }}</flux:badge></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4"><x-wfm.empty icon="wrench-screwdriver" message="Sin mantenimientos registrados." /></flux:table.cell></flux:table.row>
            @endforelse
        </x-wfm.table>
        <div class="mt-4">{{ $maintenances->links() }}</div>
    </x-wfm.section>

    <x-wfm.section :title="'Historial de auditorías (' . $audits->total() . ')'">
        <x-wfm.table :headers="[
            ['label' => 'Auditoría'],
            ['label' => 'Resultado'],
            ['label' => 'Fecha'],
            ['label' => 'Conciliación'],
        ]" :loading="false" empty="Sin auditorías registradas.">
            @forelse($audits as $entry)
                <flux:table.row :key="'audit-' . $entry->id">
                    <flux:table.cell class="text-xs font-mono">{{ $entry->audit_number }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="{{ match($entry->result) { 'verified' => 'green', 'not_found' => 'red', 'location_mismatch' => 'amber', 'custodian_mismatch' => 'amber', 'condition_mismatch' => 'amber', 'identification_mismatch' => 'amber', 'multiple_mismatches' => 'amber', 'requires_review' => 'blue', 'unregistered' => 'zinc', 'pending' => 'zinc', default => 'zinc' } }}">{{ $entry->result }}</flux:badge></flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $entry->verified_at ? \Carbon\Carbon::parse($entry->verified_at)->format('Y-m-d') : '—' }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="{{ match($entry->resolution_status) { 'open' => 'amber', 'resolved' => 'green', 'dismissed' => 'zinc', default => 'zinc' } }}">{{ $entry->resolution_status }}</flux:badge></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4"><x-wfm.empty icon="clipboard-document-check" message="Sin auditorías registradas." /></flux:table.cell></flux:table.row>
            @endforelse
        </x-wfm.table>
        <div class="mt-4">{{ $audits->links() }}</div>
    </x-wfm.section>

    <x-wfm.section :title="'Historial de disposiciones (' . $disposals->total() . ')'">
        <x-wfm.table :headers="[
            ['label' => 'Número'],
            ['label' => 'Motivo / Método'],
            ['label' => 'Fecha'],
            ['label' => 'Estado'],
        ]" :loading="false" empty="Sin disposiciones registradas.">
            @forelse($disposals as $disposal)
                <flux:table.row :key="'disposal-' . $disposal->id">
                    <flux:table.cell class="text-xs font-mono">{{ $disposal->disposal_number }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $disposal->reason }} / {{ $disposal->method }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $disposal->executed_at ? \Carbon\Carbon::parse($disposal->executed_at)->format('Y-m-d') : \Carbon\Carbon::parse($disposal->requested_at)->format('Y-m-d') }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="{{ match($disposal->status) { 'draft' => 'zinc', 'pending_review' => 'amber', 'under_review' => 'amber', 'approved' => 'blue', 'executed' => 'green', 'rejected' => 'red', 'cancelled' => 'zinc', default => 'zinc' } }}">{{ $disposal->status }}</flux:badge></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4"><x-wfm.empty icon="archive-box" message="Sin disposiciones registradas." /></flux:table.cell></flux:table.row>
            @endforelse
        </x-wfm.table>
        <div class="mt-4">{{ $disposals->links() }}</div>
    </x-wfm.section>

    <x-wfm.section :title="'Historial de movimientos (' . $asset->movements->count() . ')'">
        <x-wfm.table :headers="[
            ['label' => 'Evento'],
            ['label' => 'Detalle'],
            ['label' => 'Fecha'],
        ]" :loading="false" empty="Sin movimientos registrados.">
            @forelse($asset->movements as $movement)
                <flux:table.row :key="'movement-' . $movement->id">
                    <flux:table.cell class="text-xs font-medium">{{ $movement->movement_type->label() }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $movement->description }}</flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $movement->occurred_at?->format('Y-m-d H:i') }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="3"><x-wfm.empty icon="clock" message="Sin movimientos registrados." /></flux:table.cell></flux:table.row>
            @endforelse
        </x-wfm.table>
    </x-wfm.section>
</div>
