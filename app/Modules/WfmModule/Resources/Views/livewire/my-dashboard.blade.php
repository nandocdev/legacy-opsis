<div>
    <x-wfm.page-header title="Mi Dashboard" description="Resumen de tus métricas: asistencia, productividad, AHT y calidad (últimos 30 días)" data-tour="my-dashboard-header">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <flux:button :href="route('schedules.my-day')" wire:navigate size="sm" variant="outline" icon="clock">Mi Jornada</flux:button>
                <flux:button :href="route('schedules.my-schedule')" wire:navigate size="sm" variant="outline" icon="calendar">Mi Horario</flux:button>
            </div>
        </x-slot:actions>
    </x-wfm.page-header>

    @if(empty($dashboard['today']) && ($dashboard['kpis']['total_llamadas'] ?? 0) === 0 && ($dashboard['quality']['total'] ?? 0) === 0)
        <x-wfm.empty icon="presentation-chart-bar" message="Aún no tienes actividad registrada en los últimos 30 días." class="h-64" />
    @else
    <div class="space-y-4">
        {{-- Hoy --}}
        <div class="bg-white border border-[#e2e8f0] rounded-md p-3 flex flex-wrap items-center gap-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Hoy · {{ $dashboard['today']['date'] ?? now()->toDateString() }}</p>
                <p class="text-sm font-bold text-[#0f172a] tabular-nums">
                    {{ $dashboard['today']['scheduled_entry'] ?? '—' }} – {{ $dashboard['today']['scheduled_exit'] ?? '—' }}
                    <span class="font-normal text-slate-500">programado</span>
                </p>
            </div>
            <flux:badge color="{{ ($dashboard['today']['entry_status'] ?? '') === 'puntual' ? 'green' : 'amber' }}" size="sm">
                {{ $dashboard['today']['entry_status'] ?? 'sin programación' }}
            </flux:badge>
            <div class="text-sm text-slate-600 tabular-nums">
                {{ $dashboard['today']['calls'] ?? 0 }} llamadas · AHT {{ gmdate('i:s', (int) ($dashboard['today']['aht'] ?? 0)) }}
            </div>
            <div class="ml-auto flex gap-2">
                <flux:button :href="route('schedules.leave-management')" wire:navigate size="sm" variant="ghost">Mis Permisos ({{ $dashboard['leaves']['pendientes'] ?? 0 }})</flux:button>
                <flux:button :href="route('schedules.swap-management')" wire:navigate size="sm" variant="ghost">Cambios de Turno</flux:button>
            </div>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
            @php $k = $dashboard['kpis']; @endphp
            <div class="bg-white border border-[#e2e8f0] rounded-md p-3 border-l-2 border-l-emerald-500">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Adherencia</p>
                <p class="text-2xl font-bold text-[#0f172a] tabular-nums">{{ $k['adherencia_pct'] }}%</p>
                <p class="text-xs text-slate-500">promedio 30d</p>
            </div>
            <div class="bg-white border border-[#e2e8f0] rounded-md p-3 border-l-2 border-l-sky-600">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Asistencia</p>
                <p class="text-2xl font-bold text-[#0f172a] tabular-nums">{{ $k['asistencia_pct'] }}%</p>
                <p class="text-xs text-slate-500">ausencias: {{ $k['ausentismo_dias'] }} permisos</p>
            </div>
            <div class="bg-white border border-[#e2e8f0] rounded-md p-3 border-l-2 border-l-teal-600">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Productividad</p>
                <p class="text-2xl font-bold text-[#0f172a] tabular-nums">{{ $k['productividad_pct'] }}%</p>
                <p class="text-xs text-slate-500">{{ $k['total_llamadas'] }} llamadas 30d</p>
            </div>
            <div class="bg-white border border-[#e2e8f0] rounded-md p-3">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">AHT</p>
                <p class="text-2xl font-bold text-[#0f172a] tabular-nums">{{ gmdate('i:s', (int) $k['aht_segundos']) }}</p>
                <p class="text-xs text-slate-500">promedio ponderado</p>
            </div>
            <div class="bg-white border border-[#e2e8f0] rounded-md p-3 border-l-2 border-l-amber-500">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Calidad</p>
                <p class="text-2xl font-bold text-[#0f172a] tabular-nums">{{ $k['calidad_promedio'] }}</p>
                <p class="text-xs text-slate-500">{{ $dashboard['quality']['total'] ?? 0 }} evals · {{ $dashboard['quality']['red_flags'] ?? 0 }} red flags</p>
            </div>
            <div class="bg-white border border-[#e2e8f0] rounded-md p-3">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Coaching</p>
                <p class="text-2xl font-bold text-[#0f172a] tabular-nums">{{ $dashboard['quality']['coaching_pendiente'] ?? 0 }}</p>
                <p class="text-xs text-slate-500">sesiones pendientes</p>
            </div>
        </div>

        {{-- Tendencia + semana --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 bg-white border border-[#e2e8f0] rounded-md p-3">
                <p class="text-sm font-bold text-[#0f172a]">Tendencia 30 días</p>
                <div class="overflow-x-auto mt-2">
                    <table class="w-full text-xs">
                        <thead><tr class="text-slate-500 uppercase text-[10px]">
                            <th class="text-left py-1">Fecha</th><th class="text-right">Adh.%</th><th class="text-right">Llamadas</th><th class="text-right">AHT</th><th class="text-right">Min. conectado</th>
                        </tr></thead>
                        <tbody class="tabular-nums">
                            @foreach(array_slice($dashboard['trend'], -10) as $row)
                            <tr class="border-t border-slate-100">
                                <td class="py-1">{{ $row['date'] }}</td>
                                <td class="text-right">{{ $row['adherence'] }}%</td>
                                <td class="text-right">{{ $row['calls'] }}</td>
                                <td class="text-right">{{ gmdate('i:s', (int) $row['aht']) }}</td>
                                <td class="text-right">{{ $row['connected'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-[11px] text-slate-500 mt-2">Nota: ocupación/productividad usan definición actual del sistema (productive/connected). Ver auditoría de KPIs.</p>
            </div>
            <div class="space-y-4 min-w-0">
                <div class="bg-white border border-[#e2e8f0] rounded-md p-3">
                    <p class="text-sm font-bold text-[#0f172a]">Mi semana</p>
                    @forelse($dashboard['week'] as $shift)
                        <div class="flex justify-between text-xs py-1 border-t border-slate-100 tabular-nums">
                            <span class="font-semibold">{{ $shift['date'] ?? 'Día '.$shift['day'] }}</span>
                            <span>{{ $shift['start'] ?? '—' }} – {{ $shift['end'] ?? '—' }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Sin turnos publicados esta semana.</p>
                    @endforelse
                </div>
                <div class="bg-white border border-[#e2e8f0] rounded-md p-3">
                    <p class="text-sm font-bold text-[#0f172a]">Calidad reciente</p>
                    @forelse($dashboard['quality']['ultimas'] as $ev)
                        <div class="flex justify-between items-center text-xs py-1 border-t border-slate-100 tabular-nums">
                            <span>{{ $ev['date'] }} · {{ $ev['classification'] ?? '—' }}</span>
                            <span class="font-bold">{{ $ev['score'] }}</span>
                            @if($ev['red_flag'])<flux:badge color="red" size="sm">red flag</flux:badge>@endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Sin evaluaciones recientes.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
