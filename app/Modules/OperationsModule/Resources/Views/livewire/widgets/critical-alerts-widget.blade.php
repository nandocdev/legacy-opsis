<x-wfm.widget title="Alertas críticas" description="Condiciones que requieren atención inmediata" icon="exclamation-triangle">
    <div class="space-y-2.5">
        @if($pendingApprovals > 0)
            <div class="flex items-start gap-2.5 rounded border border-amber-200 bg-amber-50/70 px-3 py-2.5" style="border-radius:4px">
                <flux:icon name="clock" class="h-4 w-4 text-amber-600 mt-0.5 shrink-0" aria-hidden="true" />
                <div class="min-w-0">
                    <p class="type-body-dense font-semibold text-slate-900">Pendientes de aprobación</p>
                    <p class="type-body-dense text-slate-600">Hay {{ $pendingApprovals }} solicitud(es) esperando revisión de WFM.</p>
                </div>
            </div>
        @endif

        @foreach($scheduleConflicts as $conflict)
            <div class="flex items-start gap-2.5 rounded border border-amber-200 bg-amber-50/70 px-3 py-2.5" style="border-radius:4px">
                <flux:icon name="shield-exclamation" class="h-4 w-4 text-amber-600 mt-0.5 shrink-0" aria-hidden="true" />
                <div class="min-w-0">
                    <p class="type-body-dense font-semibold text-slate-900">Inconsistencia horaria</p>
                    <p class="type-body-dense text-slate-600">{{ $conflict['message'] }}</p>
                </div>
            </div>
        @endforeach

        @foreach($criticalQueues as $queue)
            <div class="flex items-start gap-2.5 rounded border border-rose-200 bg-rose-50/70 px-3 py-2.5" style="border-radius:4px">
                <flux:icon name="exclamation-triangle" class="h-4 w-4 text-rose-600 mt-0.5 shrink-0" aria-hidden="true" />
                <div class="min-w-0">
                    <p class="type-body-dense font-semibold text-slate-900">SLA crítico: {{ $queue['name'] }}</p>
                    <p class="type-body-dense text-slate-600">En espera: {{ $queue['waiting'] }}. SL: {{ round($queue['sl'], 0) }}%.</p>
                </div>
            </div>
        @endforeach

        @if($pendingApprovals === 0 && empty($scheduleConflicts) && empty($criticalQueues))
            <x-wfm.empty icon="check-circle" message="Sin alertas críticas" description="No hay alertas críticas en este momento." />
        @endif
    </div>
</x-wfm.widget>
