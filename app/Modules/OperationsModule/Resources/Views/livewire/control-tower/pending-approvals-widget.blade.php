<x-wfm.widget title="Pendientes" description="Aprobaciones y solicitudes por gestionar" icon="inbox-stack" class="h-full">
    <div class="grid grid-cols-2 gap-2.5">
        <div class="rounded border border-wfm-hairline bg-wfm-canvas/40 p-3 text-center" style="border-radius:4px">
            <p class="type-kpi-val text-slate-900 tabular-nums">{{ $pendingApprovals }}</p>
            <p class="type-label-caps text-slate-500 mt-1">Aprobaciones</p>
        </div>
        <div class="rounded border border-wfm-hairline bg-wfm-canvas/40 p-3 text-center" style="border-radius:4px">
            <p class="type-kpi-val text-amber-700 tabular-nums">{{ $pendingLeaves }}</p>
            <p class="type-label-caps text-slate-500 mt-1">Permisos</p>
        </div>
        <div class="rounded border border-wfm-hairline bg-wfm-canvas/40 p-3 text-center" style="border-radius:4px">
            <p class="type-kpi-val text-wfm-operational tabular-nums">{{ $pendingSwaps }}</p>
            <p class="type-label-caps text-slate-500 mt-1">Cambios</p>
        </div>
        <div class="rounded border border-wfm-hairline bg-wfm-canvas/40 p-3 text-center" style="border-radius:4px">
            <p class="type-kpi-val text-slate-800 tabular-nums">{{ $vacations }}</p>
            <p class="type-label-caps text-slate-500 mt-1">Vacaciones</p>
        </div>
    </div>

    <x-slot:footer>
        <div class="flex items-center justify-between gap-2">
            <span class="type-body-dense text-slate-500">Aprobados hoy: <strong class="text-slate-700 tabular-nums">{{ $approvedLeaves }}</strong></span>
            @if (Route::has('schedules.leave-request'))
                <a href="{{ route('schedules.leave-request') }}" class="type-body-dense font-semibold text-wfm-operational hover:underline">Ver bandeja</a>
            @endif
        </div>
    </x-slot:footer>
</x-wfm.widget>
