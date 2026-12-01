<div class="container mx-auto px-4 py-8 max-w-3xl space-y-4">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.disposals.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">{{ $disposal->disposal_number }}</h1>
            </div>
            <span class="text-sm text-slate-500">{{ $disposal->status->label() }}</span>
        </div>
        <div class="p-4 grid grid-cols-2 gap-4 text-sm">
            <div><span class="text-slate-500">Bien:</span> {{ $detail->asset_code }} — {{ $detail->asset_description }}</div>
            <div><span class="text-slate-500">Motivo / Método:</span> {{ $disposal->reason->label() }} / {{ $disposal->method->label() }}</div>
            <div class="col-span-2"><span class="text-slate-500">Justificación:</span> {{ $disposal->justification }}</div>
            <div><span class="text-slate-500">Solicitante:</span> {{ $detail->requested_by_name ?? '—' }} ({{ $disposal->requested_at?->format('Y-m-d') }})</div>
            @if($disposal->executed_at)<div><span class="text-slate-500">Fecha efectiva:</span> {{ $disposal->executed_at->format('Y-m-d H:i') }}</div>@endif
            @if($disposal->source_maintenance_id)<div><span class="text-slate-500">Origen:</span> Mantenimiento #{{ $disposal->source_maintenance_id }}</div>@endif
            @if($disposal->source_finding_id)<div><span class="text-slate-500">Origen:</span> Hallazgo #{{ $disposal->source_finding_id }}</div>@endif
        </div>
        @if(!$isTerminal)
            <div class="p-4 border-t border-slate-200 space-y-4">
                <h2 class="font-semibold">Acciones</h2>
                @if($status->value === 'draft')
                    <flux:button wire:click="submit" variant="primary">Presentar para evaluación</flux:button>
                @endif
                @if($status->value === 'pending_review')
                    <flux:button wire:click="startReview" variant="primary">Iniciar evaluación</flux:button>
                @endif
                @if($status->value === 'under_review')
                    <div class="space-y-3 border-t border-slate-200 pt-4">
                        <h3 class="text-sm font-medium">Evaluación técnica</h3>
                        <flux:field><flux:textarea wire:model="assessmentForm.assessment_notes" label="Notas de evaluación *" rows="3" /><flux:error name="assessmentForm.assessment_notes" /></flux:field>
                        <flux:field>
                            <flux:select wire:model="assessmentForm.assessment_recommendation" label="Recomendación">
                                <option value="proceed">Proceder con la baja</option>
                                <option value="reject">Rechazar la baja</option>
                            </flux:select>
                        </flux:field>
                        <div class="flex space-x-3">
                            <flux:button wire:click="assess" variant="primary">Registrar evaluación</flux:button>
                        </div>
                    </div>
                    <div class="space-y-3 border-t border-slate-200 pt-4">
                        <h3 class="text-sm font-medium">Decisión</h3>
                        <flux:field><flux:textarea wire:model="decisionForm.comments" label="Comentarios de aprobación" rows="2" /></flux:field>
                        <div class="flex space-x-3">
                            <flux:button wire:click="approve" variant="primary">Aprobar</flux:button>
                        </div>
                        <flux:field><flux:textarea wire:model="decisionForm.reason" label="Motivo de rechazo / cancelación" rows="2" /><flux:error name="decisionForm.reason" /></flux:field>
                        <div class="flex space-x-3">
                            <flux:button wire:click="reject" variant="danger">Rechazar</flux:button>
                            <flux:button wire:click="cancel" variant="ghost">Cancelar</flux:button>
                        </div>
                    </div>
                @endif
                @if($status->value === 'approved')
                    <div class="flex space-x-3">
                        <flux:button wire:click="execute" variant="primary">Ejecutar baja definitiva</flux:button>
                        <flux:button wire:click="cancel" variant="ghost">Cancelar</flux:button>
                    </div>
                    <flux:field><flux:textarea wire:model="decisionForm.reason" label="Motivo de cancelación" rows="2" /><flux:error name="decisionForm.reason" /></flux:field>
                @endif
            </div>
        @endif
    </div>
</div>
