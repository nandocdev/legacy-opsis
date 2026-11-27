<div class="space-y-6">
    @php
        $unit = $detail->unit;
    @endphp

    <x-wfm.page-header :title="$unit->name" :description="'Código: '.$unit->code.' · '.$unit->typeLabel">
        <x-slot:actions>
            <flux:button href="{{ route('organization.structure') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver a Estructura</flux:button>
            @can('update', \App\Modules\OrganizationModule\Models\OrganizationalUnit::class)
                @if($unit->isActive)
                    <flux:button wire:click="deactivate" variant="danger" icon="pause-circle">Desactivar</flux:button>
                @else
                    <flux:button wire:click="activate" variant="primary" icon="play-circle">Activar</flux:button>
                @endif
            @endcan
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    @if($errorMessage !== '')
        <flux:callout variant="danger" icon="exclamation-triangle">
            {{ $errorMessage }}
        </flux:callout>
    @endif

    @if($detail->ancestors !== [])
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <span>Ruta jerárquica:</span>
            @foreach($detail->ancestors as $ancestor)
                <a href="{{ route('organization.unit-detail', $ancestor->id) }}" wire:navigate class="hover:text-slate-900 hover:underline">
                    {{ $ancestor->name }}
                </a>
                <span>/</span>
            @endforeach
            <span class="font-semibold text-slate-900">{{ $unit->name }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <x-wfm.section title="Información General">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Código</dt>
                        <dd class="mt-1 font-mono text-slate-900">{{ $unit->code }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipo</dt>
                        <dd class="mt-1"><flux:badge size="sm" color="zinc">{{ $unit->typeLabel }}</flux:badge></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estado</dt>
                        <dd class="mt-1">
                            <x-wfm.agent-status
                                :status="$unit->isActive ? 'available' : 'offline'"
                                :label="$unit->isActive ? 'Activa' : 'Inactiva'"
                                size="xs"
                            />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Unidad Superior</dt>
                        <dd class="mt-1 text-slate-900">
                            @if($detail->parent)
                                <a href="{{ route('organization.unit-detail', $detail->parent->id) }}" wire:navigate class="hover:underline">
                                    {{ $detail->parent->code }} · {{ $detail->parent->name }}
                                </a>
                            @else
                                <span class="text-slate-500">Nivel Raíz</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Descripción</dt>
                        <dd class="mt-1 text-slate-700">{{ $unit->description ?: '—' }}</dd>
                    </div>
                </dl>
            </x-wfm.section>

            <x-wfm.section title="Unidades Dependientes Directas ({{ count($detail->children) }})">
                @if($detail->children === [])
                    <x-wfm.empty icon="building-office-2" message="Esta unidad no tiene unidades dependientes directas." />
                @else
                    <div class="divide-y divide-slate-200">
                        @foreach($detail->children as $child)
                            <div wire:key="child-{{ $child->id }}" class="flex items-center justify-between py-2.5 text-sm">
                                <div>
                                    <a href="{{ route('organization.unit-detail', $child->id) }}" wire:navigate class="font-medium text-slate-900 hover:underline">
                                        {{ $child->name }}
                                    </a>
                                    <span class="ml-2 font-mono text-xs text-slate-500">{{ $child->code }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <flux:badge size="sm" color="zinc">{{ $child->typeLabel }}</flux:badge>
                                    <x-wfm.agent-status
                                        :status="$child->isActive ? 'available' : 'offline'"
                                        :label="$child->isActive ? 'Activa' : 'Inactiva'"
                                        size="xs"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-wfm.section>
        </div>

        <div class="space-y-6">
            <x-wfm.section title="Indicadores y Auditoría">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Descendientes</dt>
                        <dd class="mt-1 text-xl font-bold text-slate-900">{{ $detail->descendantCount }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dotación de Personal</dt>
                        <dd class="mt-1 text-xs text-slate-500">
                            @if($headcount->available)
                                Directos: {{ $headcount->directCount }} · Subárbol: {{ $headcount->subtreeCount }}
                            @else
                                {{ $headcount->reason }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Creado</dt>
                        <dd class="mt-1 text-slate-700">{{ $detail->createdAt ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Última Actualización</dt>
                        <dd class="mt-1 text-slate-700">{{ $detail->updatedAt ?? '—' }}</dd>
                    </div>
                </dl>
            </x-wfm.section>
        </div>
    </div>
</div>
