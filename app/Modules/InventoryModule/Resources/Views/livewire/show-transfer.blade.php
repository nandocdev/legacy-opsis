<div class="container mx-auto px-4 py-8 max-w-3xl">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.transfers.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">{{ $transfer->transfer_number }}</h1>
            </div>
            <span class="text-sm text-slate-500">{{ $transfer->status->label() }}</span>
        </div>
        <div class="p-4 grid grid-cols-2 gap-4 text-sm">
            <div><span class="text-slate-500">Bien:</span> {{ $detail->asset_code }} — {{ $detail->asset_description }}</div>
            <div><span class="text-slate-500">Tipo:</span> {{ $transfer->transfer_type->label() }} @if($transfer->requires_approval)(requiere aprobación)@else (directa)@endif</div>
            <div><span class="text-slate-500">Destino:</span> {{ $detail->destination_unit_name ?? '—' }} / {{ $detail->destination_location_name ?? '—' }}</div>
            <div><span class="text-slate-500">Solicitante:</span> {{ $detail->requested_by_name ?? '—' }} ({{ $transfer->requested_at?->format('Y-m-d H:i') }})</div>
            <div class="col-span-2"><span class="text-slate-500">Motivo:</span> {{ $transfer->reason }}</div>
        </div>
        @if($isPending || $isApproved)
            <div class="p-4 border-t border-slate-200 space-y-4">
                <h2 class="font-semibold">Acciones</h2>
                @if($isPending)
                    <div class="grid grid-cols-1 gap-3">
                        <flux:textarea wire:model="decision.comments" label="Comentarios de aprobación (opcional)" rows="2" />
                        <div class="flex space-x-3">
                            <flux:button wire:click="approve" variant="primary">Aprobar</flux:button>
                        </div>
                        <flux:textarea wire:model="decision.reason" label="Motivo de rechazo / cancelación" rows="2" />
                        <flux:error name="decision.reason" />
                        <div class="flex space-x-3">
                            <flux:button wire:click="reject" variant="danger">Rechazar</flux:button>
                            <flux:button wire:click="cancel" variant="ghost">Cancelar solicitud</flux:button>
                        </div>
                    </div>
                @endif
                @if($isApproved)
                    <div class="flex space-x-3">
                        <flux:button wire:click="executeTransfer" variant="primary">Ejecutar transferencia</flux:button>
                        <flux:button wire:click="cancel" variant="ghost">Cancelar</flux:button>
                    </div>
                    <flux:textarea wire:model="decision.reason" label="Motivo de cancelación" rows="2" />
                    <flux:error name="decision.reason" />
                @endif
            </div>
        @endif
    </div>
</div>
