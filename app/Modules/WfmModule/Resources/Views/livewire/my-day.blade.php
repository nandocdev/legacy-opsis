<div>
    <x-wfm.page-header title="Mi Jornada" description="Resumen de tu actividad y métricas del día seleccionado" tour="wfm.my-day" data-tour="my-day-header">
        <x-slot:actions>
            <div class="flex items-center gap-2 bg-wfm-surface p-1 rounded-lg border border-wfm-surface-border shadow-sm">
                <flux:button wire:click="previousDay" size="sm" variant="ghost" class="text-wfm-surface-muted hover:text-wfm-navy-900" icon="chevron-left" aria-label="Día anterior" />
                <div class="flex items-center gap-2 px-3">
                    <flux:icon.calendar class="w-4 h-4 text-wfm-surface-muted" />
                    <span class="text-sm font-bold text-wfm-navy-900 dark:text-white min-w-[120px] text-center">
                        {{ \Carbon\Carbon::parse($selectedDate)->locale('es')->isoFormat('D MMM YYYY') }}
                    </span>
                </div>
                <flux:button wire:click="nextDay" size="sm" variant="ghost"
                             class="text-wfm-surface-muted hover:text-wfm-navy-900"
                             icon="chevron-right"
                             :disabled="\Carbon\Carbon::parse($selectedDate)->isToday()"
                             aria-label="Día siguiente" />
            </div>
        </x-slot:actions>
    </x-wfm.page-header>

    @if(!$employeeId)
        <x-wfm.empty icon="user" message="No tienes un empleado asociado a tu cuenta." class="h-64" />
    @else
        <div class="space-y-4">
            {{-- Sec 1 · Estado actual + resumen --}}
            <div data-tour="my-day-header">
                <livewire:wfm.my-day.header-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
            </div>
            <div data-tour="my-day-kpis">
                <livewire:wfm.my-day.kpi-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
            </div>

            {{-- Sec 2 · Seguimiento: timeline (2/3) + adherencia (1/3) --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div data-tour="my-day-timeline" class="lg:col-span-2 min-w-0">
                    <livewire:wfm.my-day.timeline-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
                </div>
                <div class="min-w-0">
                    <livewire:wfm.my-day.schedule-compliance-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
                </div>
            </div>

            {{-- Sec 3 · Análisis de actividad --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="min-w-0">
                    <livewire:wfm.my-day.state-distribution-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
                </div>
                <div class="min-w-0">
                    <livewire:wfm.my-day.not-ready-breakdown-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
                </div>
            </div>

            {{-- Sec 4 · Rendimiento + actividad reciente --}}
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
                <div class="lg:col-span-3 min-w-0">
                    <livewire:wfm.my-day.queue-performance-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <livewire:wfm.my-day.recent-transitions-widget lazy :employee-id="$employeeId" :selected-date="$selectedDate" />
                </div>
            </div>
        </div>
    @endif
</div>
