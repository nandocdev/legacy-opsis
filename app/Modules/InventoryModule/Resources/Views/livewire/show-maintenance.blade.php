<div class="container mx-auto px-4 py-8 max-w-3xl space-y-4">
    <div class="bg-white rounded-md shadow-sm border border-slate-200">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <flux:link href="{{ route('inventory.maintenance.index') }}" variant="ghost">← Volver</flux:link>
                <h1 class="text-2xl font-bold text-slate-900">{{ $maintenance->maintenance_number }}</h1>
            </div>
            <span class="text-sm text-slate-500">{{ $maintenance->status->label() }} · {{ $maintenance->maintenance_type->label() }}</span>
        </div>
        <div class="p-4 grid grid-cols-2 gap-4 text-sm">
            <div><span class="text-slate-500">Bien:</span> {{ $detail->asset_code }} — {{ $detail->asset_description }}</div>
            <div><span class="text-slate-500">Prioridad:</span> {{ $maintenance->priority->label() }}</div>
            <div class="col-span-2"><span class="text-slate-500">Problema:</span> {{ $maintenance->problem_description }}</div>
            @if($maintenance->diagnosis)<div class="col-span-2"><span class="text-slate-500">Diagnóstico:</span> {{ $maintenance->diagnosis }}</div>@endif
            @if($maintenance->work_performed)<div class="col-span-2"><span class="text-slate-500">Trabajo:</span> {{ $maintenance->work_performed }}</div>@endif
            @if($maintenance->actual_cost !== null)<div><span class="text-slate-500">Costo final:</span> {{ $maintenance->actual_cost }}</div>@endif
        </div>
    </div>

    @if($isOpen)
    <div class="bg-white rounded-md shadow-sm border border-slate-200 p-4 space-y-6">
        <h2 class="font-semibold">Acciones</h2>

        @if($status->value === 'requested')
        <div class="space-y-3">
            <h3 class="text-sm font-medium">Programar</h3>
            <flux:field><flux:input wire:model="scheduleForm.scheduled_at" type="date" label="Fecha programada" /><flux:error name="scheduleForm.scheduled_at" /></flux:field>
            <flux:button wire:click="schedule" variant="primary">Programar</flux:button>
        </div>
        @endif

        @if(in_array($status->value, ['requested', 'scheduled']))
        <div class="space-y-3 border-t border-slate-200 pt-4">
            <h3 class="text-sm font-medium">Recibir activo</h3>
            <flux:field>
                <flux:select wire:model="receiveForm.condition_at_receipt" label="Condición al recibir">
                    <option value="new">Nuevo</option>
                    <option value="good">Bueno</option>
                    <option value="fair">Regular</option>
                    <option value="poor">Malo</option>
                    <option value="unserviceable">Irrecuperable</option>
                </flux:select>
                <flux:error name="receiveForm.condition_at_receipt" />
            </flux:field>
            <flux:button wire:click="receive" variant="primary">Recibir y pasar a mantenimiento</flux:button>
        </div>
        @endif

        @if($status->value === 'received')
        <div class="space-y-3 border-t border-slate-200 pt-4">
            <h3 class="text-sm font-medium">Iniciar intervención</h3>
            <flux:field><flux:input wire:model="startForm.provider_name" label="Proveedor / técnico externo" /><flux:error name="startForm.provider_name" /></flux:field>
            <flux:button wire:click="start" variant="primary">Iniciar</flux:button>
        </div>
        @endif

        @if(in_array($status->value, ['received', 'in_progress']))
        <div class="space-y-3 border-t border-slate-200 pt-4">
            <h3 class="text-sm font-medium">Diagnóstico</h3>
            <flux:field><flux:textarea wire:model="diagnosisForm.diagnosis" label="Diagnóstico *" rows="3" /><flux:error name="diagnosisForm.diagnosis" /></flux:field>
            <flux:button wire:click="diagnose" variant="primary">Registrar diagnóstico</flux:button>
        </div>
        @endif

        @if($status->value === 'in_progress')
        <div class="space-y-3 border-t border-slate-200 pt-4">
            <h3 class="text-sm font-medium">Completar intervención</h3>
            <flux:field><flux:textarea wire:model="completeForm.work_performed" label="Trabajo realizado *" rows="3" /><flux:error name="completeForm.work_performed" /></flux:field>
            <div class="grid grid-cols-2 gap-3">
                <flux:field>
                    <flux:select wire:model="completeForm.result" label="Resultado técnico">
                        <option value="repaired_operational">Reparado y operativo</option>
                        <option value="repaired_restricted">Reparado con restricciones</option>
                        <option value="irreparable">No reparable</option>
                        <option value="requires_followup">Requiere nueva intervención</option>
                    </flux:select>
                </flux:field>
                <flux:field>
                    <flux:select wire:model="completeForm.condition_at_completion" label="Condición">
                        <option value="new">Nuevo</option>
                        <option value="good">Bueno</option>
                        <option value="fair">Regular</option>
                        <option value="poor">Malo</option>
                        <option value="unserviceable">Irrecuperable</option>
                    </flux:select>
                </flux:field>
            </div>
            <flux:button wire:click="complete" variant="primary">Completar</flux:button>
        </div>
        @endif

        @if($status->value === 'completed')
        <div class="space-y-3 border-t border-slate-200 pt-4">
            <h3 class="text-sm font-medium">Cerrar y retornar a operación</h3>
            <div class="grid grid-cols-2 gap-3">
                <flux:field>
                    <flux:select wire:model="closeForm.result_status" label="Estado resultante *">
                        <option value="assigned">Asignado</option>
                        <option value="available">Disponible</option>
                        <option value="damaged">Dañado</option>
                        <option value="retired">Baja</option>
                    </flux:select>
                    <flux:error name="closeForm.result_status" />
                </flux:field>
                <flux:field>
                    <flux:select wire:model="closeForm.condition_at_close" label="Condición final *">
                        <option value="new">Nuevo</option>
                        <option value="good">Bueno</option>
                        <option value="fair">Regular</option>
                        <option value="poor">Malo</option>
                        <option value="unserviceable">Irrecuperable</option>
                    </flux:select>
                    <flux:error name="closeForm.condition_at_close" />
                </flux:field>
            </div>
            <flux:button wire:click="close" variant="primary">Cerrar mantenimiento</flux:button>
        </div>
        @endif

        <div class="space-y-3 border-t border-slate-200 pt-4">
            <h3 class="text-sm font-medium">Cancelar</h3>
            <flux:field><flux:textarea wire:model="cancelForm.cancellation_reason" label="Motivo de cancelación" rows="2" /><flux:error name="cancelForm.cancellation_reason" /></flux:field>
            @if(in_array($status->value, ['received', 'in_progress', 'completed']))
            <div class="grid grid-cols-2 gap-3">
                <flux:field>
                    <flux:select wire:model="cancelForm.resolution_status" label="Estado de resolución">
                        <option value="">—</option>
                        <option value="assigned">Asignado</option>
                        <option value="available">Disponible</option>
                        <option value="damaged">Dañado</option>
                        <option value="retired">Baja</option>
                    </flux:select>
                </flux:field>
                <flux:field>
                    <flux:select wire:model="cancelForm.resolution_condition" label="Condición de resolución">
                        <option value="">—</option>
                        <option value="new">Nuevo</option>
                        <option value="good">Bueno</option>
                        <option value="fair">Regular</option>
                        <option value="poor">Malo</option>
                        <option value="unserviceable">Irrecuperable</option>
                    </flux:select>
                </flux:field>
            </div>
            @endif
            <flux:button wire:click="cancel" variant="danger">Cancelar mantenimiento</flux:button>
        </div>
    </div>
    @endif
</div>
