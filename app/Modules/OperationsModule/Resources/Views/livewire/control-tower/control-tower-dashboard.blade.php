<div data-tour-auto="operations.control-tower" class="space-y-4 sm:space-y-5">
    {{-- 0 · Aviso operativo: incidencia con servicios de conexión a datos de Cisco --}}
    {{-- TODO: Refactor to FluxUI cuando exista un componente de banner/marquee --}}
    <div class="overflow-hidden rounded-md border border-amber-300 bg-amber-50 px-0 py-2 dark:border-amber-700 dark:bg-amber-950/40">
        <marquee scrollamount="4" class="text-sm font-semibold text-amber-800 dark:text-amber-200">
            ⚠️ Atención: estamos presentando problemas con los servicios de conexión a datos de Cisco. La información operativa puede presentar retrasos o datos incompletos.
        </marquee>
    </div>

    {{-- 1 · Encabezado operativo --}}
    <div data-tour="control-tower-header">
        <livewire:operations.control-tower.header-widget :selected-date="$selectedDate" :scope="$scope"
            :refresh-interval="$refreshInterval" :today-label="$todayLabel" :current-time="$currentTime"
            :greeting="$greeting" :display-name="$displayName" :role-label="$roleLabel" :role="$role" :teams="$teams"
            :team-id="$teamId" :key="'header'" />
    </div>

    {{-- 2 · Indicadores principales --}}
    <div data-tour="control-tower-kpis">
        <livewire:operations.control-tower.hero-stats-widget :employee-ids="$employeeIds" :selected-date="$selectedDate"
            :key="'hero'" wire:key="hero-widget" />
    </div>

    {{-- 3 · Estado operativo destacado (2/3) + Alertas (1/3) --}}
    <div data-tour="control-tower-ops-status" class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="xl:col-span-2 min-w-0">
            <livewire:operations.control-tower.operational-status-widget :employee-ids="$employeeIds"
                :key="'ops-status'" wire:key="ops-status-widget" />
        </div>
        <div class="xl:col-span-1 min-w-0">
            <livewire:operations.control-tower.alert-feed-widget :employee-ids="$employeeIds" :key="'alerts'"
                wire:key="alerts-widget" />
        </div>
    </div>

    {{-- 4 · Cobertura y adherencia --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="min-w-0">
            <livewire:operations.control-tower.coverage-matrix-widget :employee-ids="$employeeIds"
                :selected-date="$selectedDate" :key="'coverage'" wire:key="coverage-widget" />
        </div>
        <div class="min-w-0">
            <livewire:operations.control-tower.adherence-heatmap-widget :employee-ids="$employeeIds"
                :selected-date="$selectedDate" :key="'heatmap'" wire:key="heatmap-widget" />
        </div>
    </div>

    {{-- 5 · Rendimiento de la operación --}}
    <div data-tour="control-tower-charts" class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="min-w-0">
            <livewire:operations.control-tower.occupancy-chart-widget :employee-ids="$employeeIds"
                :selected-date="$selectedDate" :key="'occupancy'" wire:key="occupancy-widget" />
        </div>
        <div class="min-w-0">
            <livewire:operations.control-tower.sla-asa-chart-widget :employee-ids="$employeeIds"
                :selected-date="$selectedDate" :key="'sla-asa'" wire:key="sla-asa-widget" />
        </div>
    </div>

    <div data-tour="control-tower-queues" class="min-w-0">
        <livewire:operations.control-tower.queue-table-widget :employee-ids="$employeeIds"
            :selected-date="$selectedDate" :key="'queues'" wire:key="queues-widget" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="min-w-0">
            <livewire:operations.control-tower.team-performance-widget :employee-ids="$employeeIds"
                :selected-date="$selectedDate" :key="'teams'" wire:key="teams-widget" />
        </div>
        <div data-tour="control-tower-forecast" class="min-w-0">
            <livewire:operations.control-tower.forecast-comparison-widget :selected-date="$selectedDate"
                :key="'forecast'" wire:key="forecast-widget" />
        </div>
    </div>

    {{-- 6 · Centro de alertas y actividad --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="min-w-0">
            <livewire:operations.control-tower.timeline-widget :selected-date="$selectedDate" :key="'timeline'"
                wire:key="timeline-widget" />
        </div>
        <div class="min-w-0">
            <livewire:operations.control-tower.activity-feed-widget :selected-date="$selectedDate" :key="'activity'"
                wire:key="activity-widget" />
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="min-w-0">
            <livewire:operations.control-tower.notification-center-widget :employee-ids="$employeeIds"
                :selected-date="$selectedDate" :key="'notifications'" wire:key="notifications-widget" />
        </div>
        <div class="min-w-0">
            <livewire:operations.control-tower.pending-approvals-widget :key="'pending'" wire:key="pending-widget" />
        </div>
    </div>
</div>
