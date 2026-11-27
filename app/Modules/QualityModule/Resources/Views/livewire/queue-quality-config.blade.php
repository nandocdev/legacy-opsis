<div class="space-y-6">
    <x-wfm.page-header title="Configuración de Calidad por Cola" description="Formulario publicado, muestreo y hallazgos aplicables por cola del Contact Center.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.forms.index') }}" variant="ghost" icon="document-text" wire:navigate>Formularios</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="lg:col-span-1">
            <flux:card class="space-y-2">
                <flux:heading size="sm">Colas evaluables</flux:heading>
                <flux:separator />
                <div class="space-y-1">
                    @forelse($queues as $queue)
                        <button
                            wire:click="selectQueue({{ $queue->id }})"
                            class="w-full text-left px-3 py-2 rounded-md text-sm transition-colors {{ $selectedQueueId === $queue->id ? 'bg-sky-50 text-sky-700 font-semibold dark:bg-sky-900/30' : 'hover:bg-slate-50 dark:hover:bg-slate-800/50' }}"
                        >
                            <span class="block">{{ $queue->name }}</span>
                            <span class="block text-xs text-slate-400">{{ $queue->channel?->name ?? 'Sin canal' }}</span>
                        </button>
                    @empty
                        <flux:text size="xs" class="text-slate-400">No hay colas marcadas como evaluables.</flux:text>
                    @endforelse
                </div>
            </flux:card>
        </div>

        <div class="lg:col-span-3 space-y-4">
            @if($selected === null)
                <flux:card>
                    <x-wfm.empty icon="queue-list" message="Seleccione una cola para configurar su formulario y muestreo." />
                </flux:card>
            @else
                @if($configurationVersionObsolete)
                    <flux:callout color="amber" icon="exclamation-triangle">
                        La versión de formulario asignada ya no está publicada. Las nuevas evaluaciones de esta cola no aparecerán en el selector hasta que asigne una versión publicada vigente.
                    </flux:callout>
                @endif

                <flux:card class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <flux:heading size="md">{{ $selected->name }}</flux:heading>
                            <flux:text size="xs" class="text-slate-400">{{ $selected->channel?->name ?? 'Sin canal' }}</flux:text>
                        </div>
                        <flux:badge color="{{ $configuration?->isCurrentlyActive() ? 'green' : 'slate' }}">
                            {{ $configuration?->isCurrentlyActive() ? 'Activa' : 'Sin configuración activa' }}
                        </flux:badge>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <flux:select wire:model.live="formVersionId" label="Formulario publicado *">
                            <option value="">Sin formulario</option>
                            @foreach($publishedVersions as $candidate)
                                <option value="{{ $candidate->id }}">{{ $candidate->form?->name }} · v{{ $candidate->version }}</option>
                            @endforeach
                        </flux:select>
                        <div class="flex items-end">
                            <flux:switch wire:model="isActive" label="Configuración activa" />
                        </div>
                        <flux:input wire:model="validFrom" type="date" label="Vigente desde" />
                        <flux:input wire:model="validTo" type="date" label="Vigente hasta" />
                    </div>

                    <flux:separator text="Muestreo" />

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <flux:select wire:model="periodType" label="Período">
                            <option value="monthly">Mensual</option>
                            <option value="weekly">Semanal</option>
                            <option value="custom">Personalizado</option>
                        </flux:select>
                        <flux:input wire:model="periodStart" type="date" label="Inicio *" />
                        <flux:input wire:model="periodEnd" type="date" label="Fin *" />
                        <flux:input wire:model="targetPerAgent" type="number" min="0" label="Meta por agente" />
                        <flux:input wire:model="targetTotal" type="number" min="0" label="Meta total" />
                        <flux:select wire:model="samplingStrategy" label="Estrategia">
                            @foreach(App\Modules\QualityModule\Enums\SamplingStrategy::cases() as $strategy)
                                <option value="{{ $strategy->value }}" @disabled(! $strategy->isSupported())>
                                    {{ $strategy->label() }}{{ $strategy->isSupported() ? '' : ' (No disponible)' }}
                                </option>
                            @endforeach
                        </flux:select>
                        <div class="md:col-span-2">
                            <flux:input wire:model="exclusionsText" label="Exclusiones" placeholder="IDs o criterios separados por coma" />
                        </div>
                        <div class="flex items-end">
                            <flux:switch wire:model="samplingActive" label="Muestreo activo" />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <flux:button wire:click="save" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="save">Guardar configuración</flux:button>
                    </div>
                </flux:card>

                @if($compliance !== null)
                    @if($compliance['is_contradictory'] ?? false)
                        <flux:callout color="red" icon="exclamation-triangle">
                            Existe una contradicción entre la estrategia de la cola y la meta de muestreo activa para el período.
                        </flux:callout>
                    @endif
                    <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
                        <x-wfm.kpi label="Meta del período" :value="$compliance['target']" />
                        <x-wfm.kpi label="Completadas" :value="$compliance['completed']" color="success" />
                        <x-wfm.kpi label="En progreso" :value="$compliance['in_progress']" color="info" />
                        <x-wfm.kpi label="Por iniciar" :value="$compliance['pending_to_start']" color="warning" />
                        <x-wfm.kpi label="Cumplimiento" :value="$compliance['compliance'] !== null ? $compliance['compliance'].'%' : '—'" color="info" />
                        <x-wfm.kpi label="Disponibles" :value="$compliance['available']" />
                    </div>
                @endif

                <flux:card class="space-y-3">
                    <flux:heading size="sm">Hallazgos aplicables del formulario</flux:heading>
                    <flux:text size="xs" class="text-slate-400">Se configuran en el editor del formulario y quedan congelados al publicar la versión.</flux:text>
                    <div class="space-y-1">
                        @forelse($redFlags as $redFlag)
                            <div class="flex items-center justify-between text-xs">
                                <span>{{ $redFlag->redFlagCriteria?->criterio_text }}</span>
                                <flux:badge size="sm" color="red">{{ $redFlag->redFlagCriteria?->impact_type?->label() }}</flux:badge>
                            </div>
                        @empty
                            <flux:text size="xs" class="text-slate-400">El formulario no tiene hallazgos asociados.</flux:text>
                        @endforelse
                    </div>
                </flux:card>
            @endif
        </div>
    </div>
</div>
