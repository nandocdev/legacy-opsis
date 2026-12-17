<div class="max-w-3xl mx-auto space-y-8 flex-1 flex flex-col">
    <div data-tour="manager-approvals-header" class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="xl">Aprobación de Permisos (Jefe Inmediato)</flux:heading>
            <flux:subheading>Gestiona las solicitudes de permiso de tu equipo de trabajo directo.</flux:subheading>
        </div>
        <x-wfm.tour-button :tour="'wfm.manager-approvals'" />
    </div>

    <flux:card data-tour="manager-approvals-list" class="p-0 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                    <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Empleado</th>
                    <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tipo / Fecha</th>
                    <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Duración</th>
                    <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Motivo</th>
                    <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y dark:divide-slate-800">
                @forelse($requests as $request)
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity">
                        <td class="py-2 px-4 text-sm">
                            <div class="flex flex-col">
                                <span class="font-bold">{{ $request->employee->first_name }} {{ $request->employee->last_name }}</span>
                                <span class="text-xs text-slate-500">{{ $request->employee->position->name ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td class="py-2 px-4 text-sm">
                            <div class="flex flex-col">
                                @php
                                    $typeLabels = [
                                        'cuatrimestral' => 'Cuatrimestral', 'compensatorio' => 'Compensatorio', 'compensatory' => 'Compensatorio',
                                        'vacation' => 'Vacaciones', 'vacaciones' => 'Vacaciones', 'enfermedad_no_profesional' => 'Enfermedad',
                                        'duelo' => 'Duelo', 'matrimonio' => 'Matrimonio', 'paternidad' => 'Paternidad',
                                        'cita_medica' => 'Cita médica', 'citacion' => 'Citación', 'gremial' => 'Gremial',
                                        'extraordinaria' => 'Extraordinaria', 'estudio' => 'Estudio', 'tesis' => 'Tesis',
                                    ];
                                @endphp
                                <span class="font-medium text-primary-600">{{ $typeLabels[$request->type] ?? ucfirst($request->type) }}</span>
                                <span class="text-xs text-slate-500">{{ $request->start_time->format('d M, Y') }}</span>
                            </div>
                        </td>
                        <td class="py-2 px-4 text-sm text-slate-500">
                            {{ round($request->minutes / 60, 1) }}h 
                            <p class="text-[10px]">{{ $request->start_time->format('H:i') }} - {{ $request->end_time->format('H:i') }}</p>
                        </td>
                        <td class="py-2 px-4 text-sm text-slate-500 max-w-xs truncate italic">
                            "{{ $request->reason }}"
                        </td>
                        <td data-tour="manager-approvals-actions" class="py-2 px-4 text-right">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="approveLeave({{ $request->id }})" 
                                             wire:confirm="¿Confirmas el visto bueno para este permiso?" 
                                             variant="primary" 
                                             size="sm" 
                                             icon="check">
                                    Dar VB
                                </flux:button>
                                <flux:button wire:click="rejectLeave({{ $request->id }})" 
                                             wire:confirm="¿Deseas rechazar esta solicitud?" 
                                             variant="subtle" 
                                             size="sm" 
                                             icon="x-mark">
                                    Rechazar
                                </flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-500 italic">
                            No tienes solicitudes pendientes de aprobación.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if($requests->hasPages())
            <div class="p-4 border-t dark:border-zinc-800">
                {{ $requests->links() }}
            </div>
        @endif
    </flux:card>

    <flux:callout variant="secondary">
        <flux:heading>Base normativa — aprobación</flux:heading>
        Arts. 14, 53-65 (licencias: preaviso 30 días, topes por tipo) · Arts. 42-44 (vacaciones) · Arts. 96-97 (extra: tope 25%, DG 50%) · Art. 107 (impedimento por parentesco: reasignar aprobación).
    </flux:callout>
</div>
