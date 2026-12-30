<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="flex-1">
        @php
            $maintenance = \App\Modules\CoreModule\Models\AppSetting::get('maintenance_mode');
        @endphp

        @if($maintenance && ($maintenance['enabled'] ?? false))
            <div
                class="mb-4 flex items-center gap-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-800/60 dark:bg-amber-950/30">
                <flux:icon.exclamation-triangle class="size-4 text-amber-600 dark:text-amber-400" />
                <flux:text class="text-xs font-medium text-amber-800 dark:text-amber-200">
                    Modo Mantenimiento Activo - Acceso Público Restringido
                </flux:text>
            </div>
        @endif

        @auth
            <livewire:releases.banner />
        @endauth

        {{ $slot ?? '' }}
        @yield('content')
    </flux:main>
</x-layouts::app.sidebar>