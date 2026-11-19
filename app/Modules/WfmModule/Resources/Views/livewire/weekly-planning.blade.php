<div class="space-y-4 flex-1 flex flex-col">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <flux:heading size="xl">Planificación semanal</flux:heading>
                <flux:badge size="sm" color="blue">WFM</flux:badge>
            </div>
            <flux:subheading>Administra los períodos de planificación de horarios del Centro de Contactos.</flux:subheading>
        </div>
        @can('schedules.manage')
            <flux:button wire:click="confirmCreateWeek" icon="plus" variant="primary" size="sm">Nueva Semana</flux:button>
        @endcan
    </div>

    {{-- Resumen --}}
    <div class="grid grid-cols-3 gap-2 sm:gap-3" aria-label="Resumen de planificación">
        <x-wfm.kpi :value="$totals['total']" label="Semanas registradas" icon="calendar-days" />
        <x-wfm.kpi :value="$totals['draft']" label="En preparación" :comparison="$totals['draft'] > 0 ? 'borradores activos' : 'sin borradores'" icon="clock" color="warning" />
        <x-wfm.kpi :value="$totals['published']" label="Publicadas" icon="check-badge" color="success" />
    </div>

    {{-- Filtros --}}
    <flux:card class="p-3 !rounded-md">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1 sm:basis-64">
                <flux:input wire:model.live.debounce.400ms="search" placeholder="N.° de semana (ej. 32) o fecha (d/m/a)…" icon="magnifying-glass" aria-label="Buscar semanas" />
            </div>
            <div class="w-full sm:w-36">
                <flux:select wire:model.live="yearFilter" aria-label="Filtrar por año">
                    <flux:select.option value="">Todos los años</flux:select.option>
                    @foreach($years as $year)
                        <flux:select.option value="{{ $year }}">{{ $year }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full sm:w-44">
                <flux:select wire:model.live="statusFilter" aria-label="Filtrar por estado">
                    <flux:select.option value="">Todos los estados</flux:select.option>
                    <flux:select.option value="draft">Borrador</flux:select.option>
                    <flux:select.option value="published">Publicada</flux:select.option>
                    <flux:select.option value="closed">Cerrada</flux:select.option>
                </flux:select>
            </div>
            <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
        </div>
        <p class="mt-2 text-xs text-slate-500 tabular-nums" wire:loading.remove>{{ $weeks->total() }} resultado(s)</p>
        <p class="mt-2 text-xs text-[#006398] font-medium" wire:loading>Cargando…</p>
    </flux:card>

    {{-- Listado --}}
    <flux:card class="p-0 overflow-hidden !rounded-md">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left border-collapse">
                <thead>
                    <tr class="border-b bg-slate-50 dark:bg-slate-900/50 sticky top-0 z-10">
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Semana</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Estado</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Equipos planificados</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500">Publicación</th>
                        <th class="py-2 px-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y dark:divide-slate-800">
                    @forelse($weeks as $week)
                        @php
                            $isCurrent = $today >= $week->week_start_date->toDateString() && $today <= $week->week_end_date->toDateString();
                            $statusVariant = match($week->status) {
                                'published' => 'success', 'closed' => 'neutral', default => 'warning'
                            };
                            $statusLabel = match($week->status) {
                                'draft' => 'Borrador', 'published' => 'Publicada', 'closed' => 'Cerrada', default => ucfirst($week->status)
                            };
                        @endphp
                        <tr @class(['hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-opacity', 'border-l-2 !border-l-[#006398]' => $isCurrent])>
                            <td class="py-2 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-[4px] bg-[#006398]/10 text-sm font-black text-[#006398] tabular-nums">{{ $week->week_start_date->weekOfYear }}</span>
                                    <div>
                                        <p class="text-sm font-semibold tabular-nums">{{ $week->week_start_date->format('d M') }} – {{ $week->week_end_date->format('d M, Y') }}</p>
                                        <p class="text-[11px] text-slate-500">Semana {{ $week->week_start_date->weekOfYear }} · {{ $week->week_start_date->year }}</p>
                                    </div>
                                    @if($isCurrent)
                                        <flux:badge size="xs" color="blue">Actual</flux:badge>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2 px-4"><flux:badge size="sm" :variant="$statusVariant">{{ $statusLabel }}</flux:badge></td>
                            <td class="py-2 px-4 text-sm tabular-nums">
                                <span class="inline-flex items-center gap-1.5"><flux:icon name="users" size="xs" class="text-slate-400" />{{ $week->team_assignments_count }} de {{ $totalTeams }}</span>
                            </td>
                            <td class="py-2 px-4 text-sm">
                                @if($week->status === 'published')
                                    <span class="tabular-nums">{{ $week->published_at?->format('d/m/Y H:i') ?? 'Publicada' }}</span>
                                @else
                                    <span class="text-slate-400 italic">Borrador — sin publicar</span>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-right whitespace-nowrap">
                                <flux:button href="{{ route('schedules.planning.board', ['week' => $week->id]) }}" variant="primary" size="sm" icon="pencil-square" wire:navigate>Gestionar Semana</flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0">
                            @if(filled($search) || filled($yearFilter) || filled($statusFilter))
                                <div class="flex flex-col items-center justify-center py-10 text-center">
                                    <flux:icon name="magnifying-glass" class="mb-3 size-8 text-slate-300" />
                                    <flux:heading size="sm">Sin resultados</flux:heading>
                                    <flux:subheading>No hay semanas que coincidan con los filtros.</flux:subheading>
                                    <flux:button variant="ghost" size="sm" wire:click="clearFilters" class="mt-2">Limpiar filtros</flux:button>
                                </div>
                            @else
                                <div class="flex flex-col items-center justify-center py-10 text-center">
                                    <flux:icon name="calendar-days" class="mb-3 size-8 text-slate-300" />
                                    <flux:heading size="sm">Sin semanas registradas</flux:heading>
                                    <flux:subheading>Cree la primera semana para empezar a planificar.</flux:subheading>
                                    @can('schedules.manage')
                                        <flux:button variant="primary" size="sm" wire:click="confirmCreateWeek" icon="plus" class="mt-2">Crear primera semana</flux:button>
                                    @endcan
                                </div>
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($weeks->hasPages())
            <div class="p-4 border-t dark:border-slate-800">{{ $weeks->links() }}</div>
        @endif
    </flux:card>

    {{-- Modal Nueva Semana --}}
    <flux:modal name="create-week" wire:model="showCreateModal" class="w-full max-w-md space-y-4">
        <div>
            <flux:heading size="lg">Nueva semana de planificación</flux:heading>
            <flux:subheading>La semana inicia lunes y abarca 7 días. Se creará como borrador.</flux:subheading>
        </div>
        <form wire:submit="createNextWeek" class="space-y-4">
            <flux:field>
                <flux:label>Fecha de inicio (lunes)</flux:label>
                <flux:input type="date" wire:model.live="newStartDate" step="7" />
                <flux:error name="newStartDate" />
            </flux:field>
            @if($nextWeekStart && $nextWeekEnd)
                <div class="rounded-[4px] border border-[#006398]/25 bg-[#006398]/5 p-3 text-sm space-y-1">
                    <p><strong>Período:</strong> <span class="tabular-nums">{{ \Carbon\Carbon::parse($nextWeekStart)->format('d M, Y') }} – {{ \Carbon\Carbon::parse($nextWeekEnd)->format('d M, Y') }}</span></p>
                    <p><strong>Semana ISO n.°:</strong> <span class="tabular-nums">{{ $this->previewWeekNumber() }}</span></p>
                    <p class="text-xs text-slate-500">Estado inicial: Borrador (no es horario oficial hasta publicarse).</p>
                </div>
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="subtle" type="button">Cancelar</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" icon="check">Crear semana</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
