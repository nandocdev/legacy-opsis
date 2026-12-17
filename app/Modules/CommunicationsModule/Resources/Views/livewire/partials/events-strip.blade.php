{{-- Próximos eventos: no existe fuente de datos en el repositorio, estado vacío real --}}
<section aria-labelledby="eventos-titulo" class="overflow-hidden rounded-md border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-4 pb-3 dark:border-slate-800">
        <div>
            <h2 id="eventos-titulo" class="text-[15px] font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">Próximos Eventos</h2>
            <p class="text-xs text-slate-500">Agenda operativa de la comunidad.</p>
        </div>
    </div>
    <div class="p-4">
        <x-wfm.empty
            icon="calendar"
            message="Sin eventos próximos"
            description="Aún no hay una fuente de eventos conectada. Cuando exista un calendario operativo, la agenda aparecerá aquí." />
    </div>
</section>
