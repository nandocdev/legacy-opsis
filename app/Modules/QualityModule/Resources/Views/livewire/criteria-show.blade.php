<div class="space-y-6">
    <x-wfm.page-header :title="'Criterio ' . $criteria->code" description="Versiones y colas donde se aplica.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.criteria.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
            @can('update', $criteria)
                <flux:button href="{{ route('quality.criteria.edit', $criteria->id) }}" variant="primary" icon="pencil" wire:navigate>Nueva versión</flux:button>
            @endcan
        </x-slot:actions>
    </x-wfm.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-3">
            @foreach($versions as $version)
                <flux:card :key="$version->id" class="space-y-2">
                    <div class="flex items-center justify-between">
                        <flux:heading size="sm">Versión {{ $version->version }}</flux:heading>
                        <flux:badge size="sm" color="{{ $version->valid_to === null ? 'green' : 'slate' }}">
                            {{ $version->valid_to === null ? 'Vigente' : 'Histórica' }}
                        </flux:badge>
                    </div>
                    <p class="text-sm">{{ $version->criterio_text }}</p>
                    <div class="flex flex-wrap gap-2 text-xs text-slate-500">
                        <span>Peso: {{ $version->puntaje }}</span>
                        <span>Vigente desde: {{ $version->valid_from?->format('d/m/Y') }}</span>
                        @if($version->valid_to)
                            <span>Hasta: {{ $version->valid_to->format('d/m/Y') }}</span>
                        @endif
                    </div>
                    @if($version->descripcion)
                        <flux:text size="xs" class="text-slate-500">{{ $version->descripcion }}</flux:text>
                    @endif
                </flux:card>
            @endforeach
        </div>

        <x-wfm.section title="Colas asignadas">
            <div class="space-y-1">
                @forelse($assignments as $assignment)
                    <div class="flex items-center justify-between text-xs">
                        <span>{{ $assignment->queue?->name }}</span>
                        <flux:badge size="sm" color="slate">v{{ $assignment->criteriaVersion?->version }}</flux:badge>
                    </div>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin asignaciones.</flux:text>
                @endforelse
            </div>
        </x-wfm.section>
    </div>
</div>
