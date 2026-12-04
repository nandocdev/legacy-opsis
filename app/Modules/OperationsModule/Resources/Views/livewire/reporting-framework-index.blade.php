<div class="space-y-4">
    <x-wfm.page-header
        title="Framework de reporting"
        description="Catálogo de reportes operativos por dominio para analizar planificación, ejecución y resultados."
    />

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($reports as $section)
            <x-wfm.widget :title="$section['title']" :description="$section['description']">
                <div class="space-y-2">
                    @foreach($section['items'] as $item)
                        <a href="{{ route($item['route']) }}" wire:navigate
                           class="flex items-center justify-between gap-3 rounded border border-wfm-hairline bg-wfm-canvas/30 px-3 py-2.5 hover:border-wfm-strong hover:bg-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-wfm-operational"
                           style="border-radius:4px">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="flex h-8 w-8 items-center justify-center rounded bg-white border border-wfm-hairline text-slate-500 shrink-0" style="border-radius:4px">
                                    <flux:icon :name="$item['icon']" class="h-4 w-4" />
                                </span>
                                <span class="type-body-dense font-semibold text-slate-800 truncate">{{ $item['label'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if(isset($item['badge']))
                                    <span class="badge-wfm-neutral">{{ $item['badge'] }}</span>
                                @endif
                                <flux:icon name="chevron-right" class="h-4 w-4 text-slate-400" aria-hidden="true" />
                            </div>
                        </a>
                    @endforeach
                </div>
            </x-wfm.widget>
        @endforeach
    </div>

    <x-wfm.widget title="Capacidad de trazabilidad" icon="shield-check">
        <p class="type-body-base text-slate-600 max-w-3xl">
            Este framework cruza <strong class="text-slate-800">planificación WFM</strong>, <strong class="text-slate-800">telemetría</strong> y <strong class="text-slate-800">resultados operativos</strong>. Cada reporte debe responder una pregunta operativa concreta: cumplimiento, cobertura, servicio, calidad o desviación.
        </p>
    </x-wfm.widget>
</div>
