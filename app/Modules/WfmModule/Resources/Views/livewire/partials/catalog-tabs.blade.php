@php
    $tabs = [
        [
            'label' => __('Tipos de Actividad'),
            'route' => 'schedules.activity-types',
            'permission' => 'wfm.catalogs.activities',
        ],
        [
            'label' => __('Motivos de Ausencia'),
            'route' => 'schedules.absence-reasons',
            'permission' => 'wfm.catalogs.absences',
        ],
        [
            'label' => __('Estados de Agente'),
            'route' => 'schedules.agent-states',
            'permission' => 'wfm.catalogs.agent_states',
        ],
    ];
@endphp

<nav class="mb-6 flex items-center gap-6 border-b border-slate-200 dark:border-slate-800" aria-label="{{ __('Catálogos WFM') }}">
    @foreach($tabs as $tab)
        @if(auth()->user()?->can($tab['permission']))
            @php($isActive = request()->routeIs($tab['route']))
            <a href="{{ route($tab['route']) }}" wire:navigate
               class="pb-3 text-sm font-medium transition-colors border-b-2 -mb-px {{ $isActive ? 'border-slate-900 text-slate-900 dark:border-white dark:text-white' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300 dark:text-slate-400 dark:hover:text-slate-200' }}">
                {{ $tab['label'] }}
            </a>
        @endif
    @endforeach
</nav>
