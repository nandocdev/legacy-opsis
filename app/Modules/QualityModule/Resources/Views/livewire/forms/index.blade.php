@php
    $statusColors = [
        'draft' => 'zinc',
        'in_review' => 'amber',
        'published' => 'green',
        'obsolete' => 'slate',
        'archived' => 'red',
    ];
@endphp

<div class="space-y-6">
    <x-wfm.page-header title="Formularios de Calidad" description="Instrumentos versionados de evaluación por cola." tour="quality.forms" data-tour="quality-forms-header">
        <x-slot:actions>
            @can('create', App\Modules\QualityModule\Models\Form::class)
                <flux:button href="{{ route('quality.forms.create') }}" variant="primary" icon="plus" wire:navigate>Nuevo Formulario</flux:button>
            @endcan
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Nombre o código..." class="!w-56" />
                <flux:select wire:model.live="statusFilter" placeholder="Estado" class="!w-40">
                    <option value="">Todos</option>
                    @foreach(App\Modules\QualityModule\Enums\FormStatus::cases() as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </flux:select>
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif

    <x-wfm.table :headers="[
        ['label' => 'Código'],
        ['label' => 'Formulario'],
        ['label' => 'Versión'],
        ['label' => 'Estado'],
        ['label' => 'Colas'],
        ['label' => 'Acciones', 'numeric' => true],
    ]" compact>
        @forelse($forms as $form)
            @php $version = $form->latestVersion; @endphp
            <flux:table.row :key="$form->id">
                <flux:table.cell>
                    <flux:badge size="sm" color="zinc">{{ $form->code }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell>
                    <div class="text-sm font-medium">{{ $form->name }}</div>
                    <div class="text-xs text-slate-400">{{ $form->description }}</div>
                </flux:table.cell>
                <flux:table.cell class="text-sm">v{{ $version?->version ?? '—' }}</flux:table.cell>
                <flux:table.cell>
                    @if($version)
                        <flux:badge size="sm" color="{{ $statusColors[$version->status->value] ?? 'zinc' }}">{{ $version->status->label() }}</flux:badge>
                    @else
                        <span class="text-xs text-slate-400">Sin versión</span>
                    @endif
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $form->queueConfigurations->count() }}</flux:table.cell>
                <flux:table.cell class="text-right">
                    <flux:dropdown>
                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />
                        <flux:menu>
                            <flux:menu.item icon="eye" href="{{ route('quality.forms.show', $form->id) }}" wire:navigate>Ver detalle</flux:menu.item>
                            @can('update', $form)
                                <flux:menu.item icon="pencil-square" href="{{ route('quality.forms.builder', $form->id) }}" wire:navigate>Abrir editor</flux:menu.item>
                                <flux:menu.item icon="pencil" href="{{ route('quality.forms.edit', $form->id) }}" wire:navigate>Editar metadatos</flux:menu.item>
                            @endcan
                            @if($version && $version->status->isEditable())
                                @can('publish', $form)
                                    <flux:menu.item icon="check-badge" wire:click="publish('{{ $version->id }}')" wire:confirm="Al publicar, las colas asignadas al formulario se moverán a esta versión. ¿Continuar?">Publicar v{{ $version->version }}</flux:menu.item>
                                @endcan
                            @endif
                        </flux:menu>
                    </flux:dropdown>
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="6">
                    <x-wfm.empty icon="document-text" message="No hay formularios registrados." />
                </flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <div>{{ $forms->links() }}</div>
</div>
