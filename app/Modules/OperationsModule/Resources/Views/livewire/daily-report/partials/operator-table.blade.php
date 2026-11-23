@php
    $incidentCount = $summary->incidentsCount;
    $hasActiveFilters = $search !== '' || $onlyIncidents || $teamId;
@endphp

<div class="rounded-md border border-wfm-hairline bg-white" data-tour="daily-report-operators">
    <div class="flex flex-col gap-2 border-b border-wfm-hairline p-3.5 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="type-headline-md text-slate-900">Desempeño por operador</h2>
            <p class="type-body-dense mt-0.5 text-slate-500">
                {{ $pagination['total'] }} {{ $pagination['total'] === 1 ? 'operador' : 'operadores' }} en el alcance
                @if($incidentCount > 0)
                    · {{ $incidentCount }} {{ $incidentCount === 1 ? 'requiere' : 'requieren' }} atención
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($onlyIncidents)
                <span class="badge-wfm-pausa"><span aria-hidden="true">▲</span>Solo incidencias</span>
            @endif
            <span class="type-body-dense text-slate-400">Ordena con los encabezados</span>
        </div>
    </div>

    <div class="touch-scroll max-h-[70vh] overflow-auto">
        <table class="w-full border-collapse">
            <thead class="sticky top-0 z-20">
                <tr>
                    <th scope="col" aria-sort="{{ $sortField === 'full_name' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}"
                        class="table-wfm-head-cell sticky left-0 z-30 min-w-52 text-left">
                        <button type="button" wire:click="sortBy('full_name')" class="inline-flex items-center gap-1 uppercase">
                            Operador
                            @if($sortField === 'full_name')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="table-wfm-head-cell hidden text-left lg:table-cell" aria-sort="{{ $sortField === 'team_name' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('team_name')" class="inline-flex items-center gap-1 uppercase">
                            Equipo
                            @if($sortField === 'team_name')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="table-wfm-head-cell hidden text-left xl:table-cell" aria-sort="{{ $sortField === 'scheduled_entry' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('scheduled_entry')" class="inline-flex items-center gap-1 uppercase">
                            Horario
                            @if($sortField === 'scheduled_entry')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="table-wfm-head-cell hidden text-center md:table-cell" aria-sort="{{ $sortField === 'realtime_entry' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('realtime_entry')" class="inline-flex items-center gap-1 uppercase">
                            Entrada
                            @if($sortField === 'realtime_entry')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="table-wfm-head-cell text-right" aria-sort="{{ $sortField === 'logged_in_seconds' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('logged_in_seconds')" class="inline-flex items-center gap-1 uppercase">
                            Conectado
                            @if($sortField === 'logged_in_seconds')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="table-wfm-head-cell text-right" aria-sort="{{ $sortField === 'calls_handled' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('calls_handled')" class="inline-flex items-center gap-1 uppercase">
                            Atendidas
                            @if($sortField === 'calls_handled')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" title="AHT: (Talk + Hold + ACW) / llamadas atendidas" class="table-wfm-head-cell hidden text-right sm:table-cell" aria-sort="{{ $sortField === 'aht_seconds' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('aht_seconds')" class="inline-flex items-center gap-1 uppercase">
                            AHT
                            @if($sortField === 'aht_seconds')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" title="Ocupación: (Talk + Hold + ACW) / (conectado − auxiliar)" class="table-wfm-head-cell hidden text-right lg:table-cell" aria-sort="{{ $sortField === 'occupancy_pct' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('occupancy_pct')" class="inline-flex items-center gap-1 uppercase">
                            Ocupación
                            @if($sortField === 'occupancy_pct')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" title="Productividad: tiempo productivo / tiempo conectado" class="table-wfm-head-cell hidden text-right xl:table-cell" aria-sort="{{ $sortField === 'productivity_pct' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('productivity_pct')" class="inline-flex items-center gap-1 uppercase">
                            Productividad
                            @if($sortField === 'productivity_pct')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" title="Adherencia consolidada del reporte diario; sin evaluar si no existe reporte" class="table-wfm-head-cell hidden text-center 2xl:table-cell" aria-sort="{{ $sortField === 'adherence_pct' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button type="button" wire:click="sortBy('adherence_pct')" class="inline-flex items-center gap-1 uppercase">
                            Adherencia
                            @if($sortField === 'adherence_pct')
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="table-wfm-head-cell text-left">Incidencias</th>
                    <th scope="col" class="table-wfm-head-cell text-center"><span class="sr-only">Detalle</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-wfm-hairline bg-white">
                @forelse($rows as $row)
                    <tr class="table-wfm-row-hover align-middle">
                        <th scope="row" class="table-wfm-cell sticky left-0 z-10 bg-white text-left shadow-[1px_0_0_0_#e2e8f0]">
                            <div class="flex items-center gap-2">
                                <span class="status-dot {{ $row['is_connected'] ? 'bg-wfm-available' : 'bg-wfm-offline' }}"
                                    title="{{ $row['is_connected'] ? 'Conectado' : 'Sin conexión' }}"
                                    aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <p class="type-data truncate text-slate-900">{{ $row['full_name'] }}</p>
                                    <p class="type-body-dense truncate text-slate-400">
                                        {{ $row['username'] ? '@'.$row['username'] : 'Sin usuario' }}
                                        <span class="sr-only">· {{ $row['is_connected'] ? 'Conectado' : 'Sin conexión' }}</span>
                                    </p>
                                </div>
                            </div>
                        </th>
                        <td class="table-wfm-cell hidden text-slate-600 lg:table-cell">{{ $row['team_name'] ?? '—' }}</td>
                        <td class="table-wfm-cell hidden whitespace-nowrap text-slate-600 xl:table-cell">
                            {{ $row['scheduled_entry'] }}
                            @if($row['scheduled_end'])
                                <span class="text-slate-400">–</span> {{ $row['scheduled_end'] }}
                            @endif
                        </td>
                        <td class="table-wfm-cell hidden text-center md:table-cell">
                            @if($row['realtime_entry'])
                                <span class="type-data {{ $row['is_late'] ? 'text-amber-700' : 'text-slate-800' }}">{{ $row['realtime_entry'] }}</span>
                                @if($row['is_late'])
                                    <span class="badge-wfm-pausa ml-1" title="Tardanza sobre el margen configurado">
                                        <span aria-hidden="true">▲</span>{{ $row['late_minutes'] > 0 ? $row['late_minutes'].'m' : '<1m' }}
                                    </span>
                                @endif
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="table-wfm-cell-numeric">{{ $row['has_telemetry'] ? gmdate('H:i:s', (int) $row['logged_in_seconds']) : '—' }}</td>
                        <td class="table-wfm-cell-numeric">{{ number_format($row['calls_handled']) }}</td>
                        <td class="table-wfm-cell-numeric hidden sm:table-cell"><x-wfm.aht :seconds="$row['aht_seconds']" /></td>
                        <td class="table-wfm-cell-numeric hidden lg:table-cell">
                            @if($row['logged_in_seconds'] > 0)
                                <div class="flex items-center justify-end gap-1.5">
                                    <div class="h-1 w-8 overflow-hidden rounded bg-wfm-soft" aria-hidden="true">
                                        <div class="h-full rounded bg-wfm-operational" style="width: {{ min(100, $row['occupancy_pct']) }}%"></div>
                                    </div>
                                    <span>{{ number_format($row['occupancy_pct'], 1) }}%</span>
                                </div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="table-wfm-cell-numeric hidden xl:table-cell">
                            @if($row['logged_in_seconds'] > 0)
                                <div class="flex items-center justify-end gap-1.5">
                                    <div class="h-1 w-8 overflow-hidden rounded bg-wfm-soft" aria-hidden="true">
                                        <div class="h-full rounded bg-wfm-tertiary" style="width: {{ min(100, $row['productivity_pct']) }}%"></div>
                                    </div>
                                    <span>{{ number_format($row['productivity_pct'], 1) }}%</span>
                                </div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="table-wfm-cell hidden text-center 2xl:table-cell">
                            @if($row['adherence_pct'] !== null)
                                <span class="badge-wfm-info" title="Adherencia según reporte consolidado">
                                    <span aria-hidden="true">●</span>{{ number_format((float) $row['adherence_pct'], 1) }}%
                                </span>
                            @else
                                <span class="badge-wfm-desconectado" title="No existe reporte consolidado de adherencia para esta fecha">
                                    <span aria-hidden="true">?</span>Sin evaluar
                                </span>
                            @endif
                        </td>
                        <td class="table-wfm-cell">
                            <div class="flex flex-wrap items-center gap-1">
                                @if($row['is_late'])
                                    <span class="badge-wfm-pausa" title="Tardanza"><span aria-hidden="true">▲</span>Tardanza</span>
                                @endif
                                @if($row['exceptions_count'] > 0)
                                    <span class="badge-wfm-critical" title="Excepción de horario registrada"><span aria-hidden="true">◆</span>Excepción</span>
                                @endif
                                @if($row['data_incomplete'])
                                    <span class="badge-wfm-desconectado" title="Datos incompletos"><span aria-hidden="true">?</span>Datos incompletos</span>
                                @endif
                                @if(! $row['has_incident'])
                                    <span class="type-body-dense text-slate-400">—</span>
                                @endif
                            </div>
                        </td>
                        <td class="table-wfm-cell text-center">
                            <button type="button"
                                wire:click="toggleDetails({{ $row['employee_id'] }})"
                                class="btn-wfm-ghost !min-h-7 !px-1.5 !py-1"
                                aria-expanded="{{ $expandedEmployeeId === $row['employee_id'] ? 'true' : 'false' }}"
                                aria-controls="operator-detail-{{ $row['employee_id'] }}"
                                aria-label="Ver detalle de {{ $row['full_name'] }}">
                                <flux:icon.chevron-down class="h-4 w-4 transition-transform {{ $expandedEmployeeId === $row['employee_id'] ? 'rotate-180' : '' }}" />
                            </button>
                        </td>
                    </tr>

                    @if($expandedEmployeeId === $row['employee_id'])
                        <tr id="operator-detail-{{ $row['employee_id'] }}" class="bg-wfm-canvas/50">
                            <td colspan="12" class="p-3">
                                @include('operations::livewire.daily-report.partials.operator-detail', [
                                    'row' => $row,
                                    'canViewOperatorDetail' => $canViewOperatorDetail,
                                ])
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="12">
                            <x-wfm.empty icon="users" message="Sin operadores para los filtros aplicados"
                                description="Ajusta la fecha, el equipo o la búsqueda para ampliar el alcance." />
                            @if($hasActiveFilters)
                                <div class="pb-3 text-center">
                                    <button type="button" wire:click="clearFilters" class="btn-wfm-secondary">Limpiar filtros</button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-col gap-2 border-t border-wfm-hairline p-2.5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <p class="type-body-dense text-slate-500" aria-live="polite">
                Mostrando {{ $pagination['from'] }}–{{ $pagination['to'] }} de {{ $pagination['total'] }}
            </p>
            <label class="flex items-center gap-1.5 type-body-dense text-slate-500">
                Filas
                <select wire:model.live="perPage" class="input-wfm !min-h-7 w-20">
                    @foreach([10, 20, 50, 100] as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="flex items-center justify-between gap-2 sm:justify-end">
            <button type="button" wire:click="gotoPage({{ $pagination['page'] - 1 }})"
                class="btn-wfm-secondary" @disabled($pagination['page'] <= 1)>
                <flux:icon.chevron-left class="h-3.5 w-3.5" />
                Anterior
            </button>
            <span class="type-body-dense text-slate-600">
                Página {{ $pagination['page'] }} de {{ $pagination['last_page'] }}
            </span>
            <button type="button" wire:click="gotoPage({{ $pagination['page'] + 1 }})"
                class="btn-wfm-secondary" @disabled($pagination['page'] >= $pagination['last_page'])>
                Siguiente
                <flux:icon.chevron-right class="h-3.5 w-3.5" />
            </button>
        </div>
    </div>
</div>
