<div class="space-y-6">
    <x-wfm.page-header :title="$record->name" :description="'Formulario ' . $record->code . ' · versión ' . $version->version">
        <x-slot:actions>
            <flux:button href="{{ route('quality.forms.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @can('update', $record)
                <flux:button href="{{ route('quality.forms.builder', ['form' => $record->id, 'version' => $version->id]) }}" variant="primary" icon="pencil-square" wire:navigate>Editor</flux:button>
            @endcan
        </x-slot:actions>
    </x-wfm.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            @foreach($sections as $section)
                <x-wfm.section :title="$section->name . ' · peso ' . $section->effectiveWeight()" :key="$section->id">
                    <div class="space-y-2">
                        @foreach($section->criteria as $criterion)
                            <div class="flex items-start justify-between gap-3 p-2 rounded bg-wfm-surface">
                                <div>
                                    <p class="text-xs font-medium">{{ $criterion->criteriaVersion?->criterio_text }}</p>
                                    <div class="flex flex-wrap gap-2 mt-1">
                                        <flux:badge size="sm" color="slate">{{ $criterion->criteriaVersion?->criteria?->code }}</flux:badge>
                                        <flux:badge size="sm" color="sky">Peso {{ $criterion->effectiveWeight() }}</flux:badge>
                                        @if($criterion->comments_required)
                                            <flux:badge size="sm" color="amber">Comentario</flux:badge>
                                        @endif
                                        @if($criterion->evidence_required)
                                            <flux:badge size="sm" color="amber">Evidencia</flux:badge>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-wfm.section>
            @endforeach

            <x-wfm.section title="Clasificaciones">
                <div class="flex flex-wrap gap-2">
                    @forelse($classifications as $classification)
                        <flux:badge color="{{ $classification->color ?? 'slate' }}">
                            {{ $classification->label }}: {{ $classification->min_score }}–{{ $classification->max_score }}
                        </flux:badge>
                    @empty
                        <flux:text size="xs" class="text-slate-400">Sin clasificaciones configuradas.</flux:text>
                    @endforelse
                </div>
            </x-wfm.section>

            <x-wfm.section title="Hallazgos críticos aplicables">
                <div class="space-y-1">
                    @forelse($redFlags as $redFlag)
                        <div class="flex items-center justify-between text-xs">
                            <span>{{ $redFlag->redFlagCriteria?->criterio_text }}</span>
                            <flux:badge size="sm" color="red">{{ $redFlag->redFlagCriteria?->impact_type?->label() }}</flux:badge>
                        </div>
                    @empty
                        <flux:text size="xs" class="text-slate-400">Sin hallazgos asociados.</flux:text>
                    @endforelse
                </div>
            </x-wfm.section>
        </div>

        <div class="space-y-4">
            <x-wfm.section title="Scoring">
                <div class="space-y-1 text-xs">
                    <div class="flex justify-between"><span class="text-slate-500">Puntaje mínimo</span><span>{{ $version->min_score ?? '—' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Crédito parcial</span><span>{{ $version->effectivePartialCreditPercentage() }}%</span></div>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Versiones">
                <div class="space-y-1">
                    @foreach($versions as $candidate)
                        <a href="{{ route('quality.forms.show', ['form' => $record->id, 'version' => $candidate->id]) }}" wire:navigate class="flex items-center justify-between text-xs p-2 rounded hover:bg-wfm-surface">
                            <span>v{{ $candidate->version }}</span>
                            <flux:badge size="sm" color="{{ $candidate->id === $version->id ? 'blue' : 'slate' }}">{{ $candidate->status->label() }}</flux:badge>
                        </a>
                    @endforeach
                </div>
            </x-wfm.section>

            <x-wfm.section title="Colas asignadas">
                <div class="space-y-1">
                    @forelse($queueConfigurations as $configuration)
                        <div class="flex items-center justify-between text-xs">
                            <span>{{ $configuration->queue?->name }}</span>
                            <flux:badge size="sm" color="{{ $configuration->isCurrentlyActive() ? 'green' : 'slate' }}">v{{ $configuration->formVersion?->version }}</flux:badge>
                        </div>
                    @empty
                        <flux:text size="xs" class="text-slate-400">Sin colas asignadas.</flux:text>
                    @endforelse
                </div>
            </x-wfm.section>

            <x-wfm.section title="Trazabilidad">
                <div class="space-y-1 text-xs">
                    <p><span class="text-slate-500">Origen:</span> {{ $record->legacy_source ?? 'manual' }}</p>
                    <p><span class="text-slate-500">Referencia:</span> {{ $record->legacy_reference ?? '—' }}</p>
                    <p><span class="text-slate-500">Fuente versión:</span> {{ $version->source }}</p>
                </div>
            </x-wfm.section>
        </div>
    </div>
</div>
