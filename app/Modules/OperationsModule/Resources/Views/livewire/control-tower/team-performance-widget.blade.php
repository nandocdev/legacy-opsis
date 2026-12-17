<x-wfm.widget title="Rendimiento por equipo" description="Ocupación, adherencia y llamadas del día" icon="user-group" wire:poll.120s>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        @forelse ($teams as $team)
            @php
                $occColor = $team['occupancy'] >= 85 ? 'text-emerald-700' : ($team['occupancy'] >= 70 ? 'text-amber-700' : ($team['occupancy'] > 0 ? 'text-rose-700' : 'text-slate-400'));
                $adhColor = $team['adherence'] >= 90 ? 'text-emerald-700' : ($team['adherence'] >= 80 ? 'text-amber-700' : ($team['adherence'] > 0 ? 'text-rose-700' : 'text-slate-400'));
            @endphp
            <a href="{{ Route::has('operations.team-performance-summary') ? route('operations.team-performance-summary', ['team' => $team['id']]) : '#' }}"
               class="block rounded border border-wfm-hairline bg-wfm-canvas/40 p-3 hover:border-wfm-strong hover:bg-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-wfm-operational"
               style="border-radius:4px" wire:navigate>
                <div class="flex items-start justify-between gap-2 mb-2">
                    <p class="type-body-dense font-semibold text-slate-900 truncate">{{ $team['name'] }}</p>
                    <span class="type-body-dense text-slate-500 tabular-nums shrink-0">{{ $team['members'] }} ag.</span>
                </div>
                <dl class="grid grid-cols-3 gap-2">
                    <div>
                        <dt class="type-label-caps text-slate-400">Occ</dt>
                        <dd class="type-data {{ $occColor }}">{{ $team['occupancy'] > 0 ? $team['occupancy'] . '%' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-400">Adh</dt>
                        <dd class="type-data {{ $adhColor }}">{{ $team['adherence'] > 0 ? $team['adherence'] . '%' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="type-label-caps text-slate-400">Llam.</dt>
                        <dd class="type-data text-slate-800">{{ number_format($team['calls']) }}</dd>
                    </div>
                </dl>
            </a>
        @empty
            <div class="sm:col-span-2">
                <x-wfm.empty icon="user-group" message="Sin métricas de equipos" description="Las métricas de intervalo se generan cada 15 minutos cuando hay horario publicado." />
            </div>
        @endforelse
    </div>
</x-wfm.widget>
