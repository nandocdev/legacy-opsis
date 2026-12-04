<div class="space-y-4">
    <x-wfm.page-header title="KPIs operativos" description="Indicadores clave de rendimiento por fecha y granularidad">
        <x-slot:actions>
            <x-wfm.tour-button :tour="'operations.kpis'" />
        </x-slot:actions>
        <x-slot:filters>
            <div class="flex flex-wrap items-center gap-2 w-full">
                <flux:select wire:model.live="granularity" size="sm" class="w-full sm:w-36" aria-label="Granularidad">
                    <option value="global">Global</option>
                    <option value="team">Por equipo</option>
                    <option value="employee">Por agente</option>
                </flux:select>

                @if($granularity === 'team')
                    <flux:select wire:model.live="teamId" size="sm" class="w-full sm:w-52" aria-label="Equipo">
                        <option value="">Todos los equipos</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </flux:select>
                @endif

                @if($granularity === 'employee')
                    <flux:select wire:model.live="employeeId" size="sm" class="w-full sm:w-56" aria-label="Agente">
                        <option value="">Todos los agentes</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->last_name }}</option>
                        @endforeach
                    </flux:select>
                @endif

                <flux:input type="date" wire:model.live="date" size="sm" class="w-full sm:w-40" aria-label="Fecha" />
            </div>
        </x-slot:filters>
    </x-wfm.page-header>

    @if($kpi)
        @php
            $pctColor = fn($v, $good=85, $warn=70) => $v === null ? 'default' : ($v >= $good ? 'success' : ($v >= $warn ? 'warning' : 'danger'));
            $invColor = fn($v, $good=20, $warn=30) => $v === null ? 'default' : ($v <= $good ? 'success' : ($v <= $warn ? 'warning' : 'danger'));
            $fmtPct = fn($v) => $v !== null ? number_format((float) $v, 1) . '%' : '—';
            $fmtSec = fn($v) => $v ? sprintf('%02d:%02d', floor($v / 60), (int) $v % 60) : '—';
        @endphp

        <div class="grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-3 xl:grid-cols-6">
            <x-wfm.kpi :value="$fmtPct($kpi->occupancy)" label="Occupancy" :color="$pctColor($kpi->occupancy)" />
            <x-wfm.kpi :value="$fmtPct($kpi->utilization)" label="Utilization" :color="$pctColor($kpi->utilization)" />
            <x-wfm.kpi :value="$fmtPct($kpi->productivity)" label="Productivity" :color="$pctColor($kpi->productivity)" />
            <x-wfm.kpi :value="$fmtPct($kpi->adherence)" label="Adherence" :color="$pctColor($kpi->adherence, 90, 80)" />
            <x-wfm.kpi :value="$fmtPct($kpi->conformance)" label="Conformance" :color="$pctColor($kpi->conformance, 90, 80)" />
            <x-wfm.kpi :value="$fmtPct($kpi->shrinkage_pct)" label="Shrinkage" :color="$invColor($kpi->shrinkage_pct)" />
        </div>

        <div class="grid grid-cols-2 gap-2.5 sm:gap-3 md:grid-cols-4 xl:grid-cols-7">
            <x-wfm.kpi :value="$fmtSec($kpi->aht_seconds)" label="AHT" />
            <x-wfm.kpi :value="$fmtSec($kpi->asa_seconds)" label="ASA" />
            <x-wfm.kpi :value="$fmtPct($kpi->service_level)" label="SL" :color="$pctColor($kpi->service_level, 80, 60)" />
            <x-wfm.kpi :value="$fmtPct($kpi->fcr_pct)" label="FCR" :color="$pctColor($kpi->fcr_pct, 80, 60)" />
            <x-wfm.kpi :value="$fmtSec($kpi->acw_seconds)" label="ACW" />
            <x-wfm.kpi :value="$fmtPct($kpi->forecast_accuracy_pct)" label="Forecast Acc." :color="$pctColor($kpi->forecast_accuracy_pct, 90, 80)" />
            <x-wfm.kpi :value="number_format((int) $kpi->total_calls)" label="Llamadas" />
        </div>
    @else
        <x-wfm.widget title="Sin datos" icon="chart-bar">
            <x-wfm.empty icon="chart-bar" message="Sin datos de KPIs" description="No hay KPIs calculados para {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}." />
        </x-wfm.widget>
    @endif

    @if($rows->isNotEmpty() && $granularity !== 'global')
        <x-wfm.widget :title="$granularity === 'team' ? 'Desglose por equipo' : 'Desglose por agente'" description="Comparativa de indicadores por unidad" :flush="true">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] border-collapse">
                    <thead class="bg-wfm-canvas border-b border-wfm-hairline">
                        <tr>
                            <th scope="col" class="table-wfm-head-cell text-left">{{ $granularity === 'team' ? 'Equipo' : 'Agente' }}</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Occ</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Util</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Prod</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Adh</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Conf</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Shrink</th>
                            <th scope="col" class="table-wfm-head-cell text-right">AHT</th>
                            <th scope="col" class="table-wfm-head-cell text-right">SL</th>
                            <th scope="col" class="table-wfm-head-cell text-right">Calls</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-wfm-hairline bg-white">
                        @forelse($rows as $row)
                            @php
                                $name = $granularity === 'team'
                                    ? ($teams->firstWhere('id', $row->dim_team_id)?->name ?? '—')
                                    : ($employees->firstWhere('id', $row->dim_employee_id)?->full_name ?? '—');
                                $cellPct = fn($v, $good=85, $warn=70) => $v === null ? 'text-slate-400' : ($v >= $good ? 'text-emerald-700' : ($v >= $warn ? 'text-amber-700' : 'text-rose-700'));
                            @endphp
                            <tr class="table-wfm-row-hover transition-colors">
                                <td class="table-wfm-cell font-semibold text-slate-900">{{ $name }}</td>
                                <td class="table-wfm-cell-numeric {{ $cellPct($row->occupancy) }}">{{ $row->occupancy ? number_format($row->occupancy, 1).'%' : '—' }}</td>
                                <td class="table-wfm-cell-numeric text-slate-700">{{ $row->utilization ? number_format($row->utilization, 1).'%' : '—' }}</td>
                                <td class="table-wfm-cell-numeric text-slate-700">{{ $row->productivity ? number_format($row->productivity, 1).'%' : '—' }}</td>
                                <td class="table-wfm-cell-numeric {{ $cellPct($row->adherence, 90, 80) }}">{{ $row->adherence ? number_format($row->adherence, 1).'%' : '—' }}</td>
                                <td class="table-wfm-cell-numeric text-slate-700">{{ $row->conformance ? number_format($row->conformance, 1).'%' : '—' }}</td>
                                <td class="table-wfm-cell-numeric text-slate-700">{{ $row->shrinkage_pct !== null ? number_format($row->shrinkage_pct, 1).'%' : '—' }}</td>
                                <td class="table-wfm-cell-numeric text-slate-700">{{ $row->aht_seconds ? sprintf('%02d:%02d', floor($row->aht_seconds / 60), (int) $row->aht_seconds % 60) : '—' }}</td>
                                <td class="table-wfm-cell-numeric {{ $cellPct($row->service_level, 80, 60) }}">{{ $row->service_level !== null ? number_format($row->service_level, 1).'%' : '—' }}</td>
                                <td class="table-wfm-cell-numeric text-slate-900 font-semibold">{{ number_format((int) $row->total_calls) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10"><x-wfm.empty icon="table-cells" message="Sin registros" description="No hay datos para el desglose seleccionado." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-wfm.widget>
    @endif
</div>
