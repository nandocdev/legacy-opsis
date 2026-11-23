<div class="space-y-3">
    <div wire:loading.delay class="fixed inset-x-0 top-0 z-50 h-0.5 bg-wfm-operational motion-safe:animate-pulse" aria-hidden="true"></div>

    @if($loadError)
        <div class="op-alert-wfm op-alert-critical" role="alert">
            <flux:icon.exclamation-triangle class="mt-0.5 h-4 w-4 shrink-0 text-wfm-danger" />
            <div class="min-w-0 flex-1">
                <p class="type-headline-md text-slate-900">No se pudo cargar el reporte</p>
                <p class="type-body-dense mt-0.5 text-slate-600">{{ $loadError }}</p>
            </div>
            <button type="button" wire:click="$refresh" class="btn-wfm-secondary shrink-0">
                <flux:icon.arrow-path class="h-3.5 w-3.5" />
                Reintentar
            </button>
        </div>
    @endif

    {{-- Encabezado de contexto --}}
    <header class="rounded-md border border-wfm-hairline bg-white" data-tour="daily-report-header">
        <div class="flex flex-col gap-3 p-3.5 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <p class="type-label-caps text-wfm-surface-muted">OPSIS · Control Tower WFM</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h1 class="type-headline-lg text-slate-900">Reporte diario</h1>
                    @if($date === now()->toDateString())
                        <x-wfm.status-badge dimension="operational" state="active" label="Jornada en curso" />
                    @endif
                    @if($summary->incidentsCount > 0)
                        <span class="badge-wfm-pausa">
                            <span aria-hidden="true">▲</span>
                            {{ $summary->incidentsCount }} {{ $summary->incidentsCount === 1 ? 'operador requiere' : 'operadores requieren' }} atención
                        </span>
                    @endif
                </div>
                <p class="type-body-dense mt-1 text-slate-500">
                    Resumen y análisis de la operación ·
                    {{ \Carbon\Carbon::parse($date)->locale('es')->translatedFormat('l d F Y') }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 type-body-dense text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="status-dot {{ $summary->lastTelemetryUpdate ? 'bg-wfm-available' : 'bg-wfm-offline' }}"></span>
                        @if($summary->lastTelemetryUpdate)
                            Sincronización {{ \Carbon\Carbon::parse($summary->lastTelemetryUpdate)->format('H:i') }}
                        @else
                            Sin sincronización registrada
                        @endif
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <flux:icon.calendar-days class="h-3.5 w-3.5" />
                        Consulta generada {{ $generatedAt->format('H:i:s') }}
                    </span>
                    <span>{{ $summary->operatorsTotal }} {{ $summary->operatorsTotal === 1 ? 'operador en alcance' : 'operadores en alcance' }}</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-wfm.tour-button :tour="'operations.daily-report'" />
                <button type="button" wire:click="$refresh" wire:loading.attr="disabled" class="btn-wfm-secondary">
                    <flux:icon.arrow-path wire:loading.class="motion-safe:animate-spin" class="h-3.5 w-3.5" />
                    Actualizar
                </button>
                <div class="inline-flex items-center rounded border border-wfm-strong bg-white" role="group" aria-label="Navegación por fecha">
                    <button type="button" wire:click="previousDay" class="btn-wfm-ghost !rounded-r-none !border-0" aria-label="Día anterior">
                        <flux:icon.chevron-left class="h-4 w-4" />
                    </button>
                    <span class="border-x border-wfm-hairline px-3 type-data text-slate-700">{{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</span>
                    <button type="button" wire:click="nextDay" class="btn-wfm-ghost !rounded-l-none !border-0" aria-label="Día siguiente">
                        <flux:icon.chevron-right class="h-4 w-4" />
                    </button>
                </div>
                <button type="button" wire:click="goToToday" class="btn-wfm-ghost">Hoy</button>
            </div>
        </div>
    </header>

    {{-- Filtros de alcance --}}
    <section class="rounded-md border border-wfm-hairline bg-white p-2.5" aria-label="Filtros del reporte">
        <div class="flex flex-wrap items-end gap-2">
            <div class="flex flex-col gap-1">
                <label for="daily-report-date" class="type-label-caps text-slate-500">Fecha de operación</label>
                <input id="daily-report-date"
                    type="date"
                    wire:model.live="date"
                    class="input-wfm w-40"
                    aria-label="Fecha de operación" />
            </div>

            <div class="flex flex-col gap-1">
                <span class="type-label-caps text-slate-500">Vista</span>
                <div class="inline-flex rounded border border-wfm-strong bg-white p-0.5" role="group" aria-label="Cambiar vista">
                    <button type="button" wire:click="switchView('operator')"
                        aria-pressed="{{ $view === 'operator' ? 'true' : 'false' }}"
                        class="btn-wfm-ghost !min-h-7 !px-2.5 !py-1 {{ $view === 'operator' ? 'bg-wfm-command !text-white' : '' }}">
                        <flux:icon.user class="h-3.5 w-3.5" />
                        Mi reporte
                    </button>
                    <button type="button" wire:click="switchView('coordinator')"
                        aria-pressed="{{ $view === 'coordinator' ? 'true' : 'false' }}"
                        class="btn-wfm-ghost !min-h-7 !px-2.5 !py-1 {{ $view === 'coordinator' ? 'bg-wfm-command !text-white' : '' }}">
                        <flux:icon.users class="h-3.5 w-3.5" />
                        Equipo
                    </button>
                </div>
            </div>

            @if($view === 'coordinator' && $teams->isNotEmpty())
                <div class="flex flex-col gap-1">
                    <span class="type-label-caps text-slate-500">Equipo</span>
                    <flux:select wire:model.live="teamId" placeholder="Todos los equipos" class="w-52" aria-label="Filtrar por equipo">
                        @foreach($teams as $team)
                            <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            @endif

            @if($view === 'coordinator')
                <div class="flex min-w-56 flex-1 flex-col gap-1 sm:max-w-xs">
                    <label for="daily-report-search" class="type-label-caps text-slate-500">Buscar operador</label>
                    <div class="relative">
                        <flux:icon.magnifying-glass class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                        <input id="daily-report-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Nombre, usuario, equipo o cargo"
                            class="input-wfm pl-8" />
                    </div>
                </div>

                <label class="flex min-h-8 items-center gap-2 rounded border border-wfm-strong px-2.5 type-body-dense text-slate-700">
                    <flux:checkbox wire:model.live="onlyIncidents" />
                    Solo incidencias
                </label>
            @endif

            @if($view === 'coordinator')
                <button type="button" wire:click="clearFilters" class="btn-wfm-ghost">
                    Limpiar filtros
                </button>
            @endif
        </div>

        @if($view === 'coordinator' && ($teamId || $search !== '' || $onlyIncidents))
            <div class="mt-2 flex flex-wrap items-center gap-1.5 border-t border-wfm-hairline pt-2">
                <span class="type-label-caps text-slate-400">Filtros activos</span>
                @if($teamId)
                    @php $activeTeamName = $teams->firstWhere('id', (int) $teamId)?->name; @endphp
                    <span class="badge-wfm-info">Equipo: {{ $activeTeamName ?? '#'.$teamId }}</span>
                @endif
                @if($search !== '')
                    <span class="badge-wfm-info">Búsqueda: {{ $search }}</span>
                @endif
                @if($onlyIncidents)
                    <span class="badge-wfm-pausa">Solo incidencias</span>
                @endif
                <button type="button" wire:click="clearFilters" class="type-body-dense text-wfm-operational underline underline-offset-2">
                    Quitar filtros
                </button>
            </div>
        @endif
    </section>

    @if(! $loadError)
        @if($view === 'operator' && ! $operator)
        <div class="rounded-md border border-wfm-hairline bg-white">
            <x-wfm.empty icon="user" message="Tu usuario no está vinculado a un empleado"
                description="El reporte personal requiere un empleado asociado. Contacta a un administrador si necesitas acceso." />
        </div>
    @else
        @include('operations::livewire.daily-report.partials.kpi-strip', ['summary' => $summary])

        @if($view === 'operator')
            @include('operations::livewire.daily-report.partials.personal', [
                'operator' => $operator,
                'canViewOperatorDetail' => $canViewOperatorDetail,
            ])
        @else
            @include('operations::livewire.daily-report.partials.analysis', ['summary' => $summary])
            @include('operations::livewire.daily-report.partials.incidents', ['summary' => $summary])
            @include('operations::livewire.daily-report.partials.operator-table', [
                'rows' => $rows,
                'pagination' => $pagination,
                'summary' => $summary,
                'canViewOperatorDetail' => $canViewOperatorDetail,
            ])
        @endif
        @endif
    @endif

    <footer class="rounded-md border border-wfm-hairline bg-wfm-canvas px-3.5 py-2.5">
        <p class="type-body-dense text-slate-500">
            <span class="font-semibold text-slate-700">Cómo leer este reporte:</span>
            un guion (—) indica información no disponible o no calculada; no equivale a cero.
            La adherencia se muestra únicamente cuando existe un reporte consolidado para la fecha.
            Las incidencias son señales para revisión: una excepción registrada no implica ausencia confirmada.
        </p>
    </footer>
</div>
