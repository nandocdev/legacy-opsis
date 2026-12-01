<div class="container mx-auto px-4 py-8 max-w-4xl space-y-4">
    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
    @endif
    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
    @endif
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.audits.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">{{ $audit->audit_number }} — {{ $audit->name }}</h1>
            </div>
            <span class="text-sm text-slate-500">{{ $audit->status->label() }}</span>
        </div>
        <div class="p-4 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            <div><span class="text-slate-500">Esperados:</span> {{ $summary['expected'] ?? 0 }}</div>
            <div><span class="text-slate-500">Verificados:</span> {{ $summary['verified'] ?? 0 }}</div>
            <div><span class="text-slate-500">Pendientes:</span> {{ $summary['pending'] ?? 0 }}</div>
            <div><span class="text-slate-500">No localizados:</span> {{ $summary['not_found'] ?? 0 }}</div>
            <div><span class="text-slate-500">Diferencias:</span> {{ $summary['mismatches'] ?? 0 }}</div>
            <div><span class="text-slate-500">Hallazgos:</span> {{ $summary['findings'] ?? 0 }}</div>
            <div><span class="text-slate-500">Resoluciones abiertas:</span> {{ $summary['open_resolutions'] ?? 0 }}</div>
            <div><span class="text-slate-500">Alcance:</span> {{ $detail->scope_type }} {{ $detail->scope_unit_name ?? $detail->scope_location_name ?? '' }}</div>
        </div>
        @if($status->value === 'draft' || $status->value === 'planned')
            <div class="p-4 border-t border-slate-200 flex space-x-3">
                <flux:button wire:click="start" variant="primary">Iniciar y generar snapshot</flux:button>
                <flux:button href="{{ route('inventory.audits.execute', $audit) }}" variant="ghost">Ir a ejecución</flux:button>
            </div>
        @endif
        @if(in_array($status->value, ['in_progress', 'under_review']))
            <div class="p-4 border-t border-slate-200 flex space-x-3">
                <flux:button href="{{ route('inventory.audits.execute', $audit) }}" variant="primary">Continuar ejecución</flux:button>
                @if($status->value === 'in_progress')
                    <flux:button wire:click="complete" variant="ghost">Finalizar levantamiento</flux:button>
                @endif
            </div>
        @endif
        @if($status->value === 'under_review')
            <div class="p-4 border-t border-slate-200 space-y-3">
                <h2 class="font-semibold">Revisión</h2>
                <flux:field><flux:textarea wire:model="decisionForm.comments" label="Comentarios de aprobación" rows="2" /></flux:field>
                <div class="flex space-x-3">
                    <flux:button wire:click="approve" variant="primary">Aprobar</flux:button>
                </div>
                <flux:field><flux:textarea wire:model="decisionForm.reason" label="Motivo de rechazo / cancelación" rows="2" /><flux:error name="decisionForm.reason" /></flux:field>
                <div class="flex space-x-3">
                    <flux:button wire:click="reject" variant="danger">Rechazar a ejecución</flux:button>
                    <flux:button wire:click="cancel" variant="ghost">Cancelar auditoría</flux:button>
                </div>
            </div>
        @endif
        @if($status->value === 'approved')
            <div class="p-4 border-t border-slate-200 flex space-x-3">
                <flux:button wire:click="close" variant="primary">Cerrar auditoría</flux:button>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-semibold">Detalle de verificación</h2>
            <flux:select wire:model.live="itemFilter" label="">
                <option value="all">Todos</option>
                <option value="pending">Pendientes</option>
                <option value="discrepancies">Discrepancias</option>
            </flux:select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-t border-slate-200 text-left text-slate-500">
                        <th class="px-4 py-2">Esperado</th>
                        <th class="px-4 py-2">Resultado</th>
                        <th class="px-4 py-2">Verificado por</th>
                        <th class="px-4 py-2">Resolución</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr class="border-t border-slate-100" wire:key="item-{{ $item->id }}">
                            <td class="px-4 py-2 font-mono">{{ $item->expected_code ?? $item->observed_code ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $item->result }}</td>
                            <td class="px-4 py-2">{{ $item->verified_by_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $item->resolution_status }}</td>
                            <td class="px-4 py-2 text-right">
                                @if($item->result !== 'verified' && $item->result !== 'pending' && $item->resolution_status === 'open' && !$status->isTerminal())
                                    <flux:button wire:click="openResolve({{ $item->id }})" variant="ghost" size="sm">Conciliar</flux:button>
                                @endif
                            </td>
                        </tr>
                        @if($resolvingItemId === $item->id)
                            <tr class="border-t border-slate-100 bg-slate-50">
                                <td colspan="5" class="px-4 py-3 space-y-2">
                                    <flux:field>
                                        <flux:select wire:model="resolveForm.resolution_status" label="Estado">
                                            <option value="resolved">Resuelta</option>
                                            <option value="dismissed">Desestimada</option>
                                        </flux:select>
                                    </flux:field>
                                    <flux:field>
                                        <flux:textarea wire:model="resolveForm.corrective_action" label="Acción correctiva *" rows="2" />
                                        <flux:error name="resolveForm.corrective_action" />
                                    </flux:field>
                                    <div class="grid grid-cols-2 gap-2">
                                        <flux:field>
                                            <flux:select wire:model="resolveForm.corrective_reference_type" label="Tipo de referencia">
                                                <option value="">—</option>
                                                <option value="transfer">Transferencia</option>
                                                <option value="maintenance">Mantenimiento</option>
                                                <option value="assignment">Asignación</option>
                                                <option value="disposal">Baja</option>
                                                <option value="other">Otro</option>
                                            </flux:select>
                                        </flux:field>
                                        <flux:field>
                                            <flux:input wire:model="resolveForm.corrective_reference_id" type="number" label="ID referencia" />
                                        </flux:field>
                                    </div>
                                    <flux:button wire:click="resolve" variant="primary" size="sm">Guardar conciliación</flux:button>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Sin detalles. Inicia la auditoría para generar el snapshot.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $items->links() }}</div>
    </div>
</div>
