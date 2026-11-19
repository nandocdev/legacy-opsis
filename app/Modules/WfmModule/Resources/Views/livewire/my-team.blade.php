<div class="space-y-4">
    @php
        $todayDow = \Carbon\Carbon::parse($date)->dayOfWeekIso;
        $currentTeam = $teams->firstWhere('id', (int) $selectedTeam);
        $scheduledToday = $assignments->filter(fn ($list) => $list->contains(fn ($a) => (int) $a->day_of_week === $todayDow))->count();
        $connectedNow = collect($statesByEmployee)->where('connected', true)->count();
        $exceptionsCount = $exceptions->flatten()->count();
        $pendingCount = collect($pendingRequests)->flatten()->count();
        $attentionMembers = $members->filter(fn ($m) => ($exceptions->has($m->id) && $exceptions->get($m->id)->isNotEmpty()) || ! empty($pendingRequests[$m->id]));
    @endphp

    {{-- Sec 1 · Contexto organizacional --}}
    <x-wfm.page-header title="Mi Equipo" description="Consulta la composición, disponibilidad y situación de tus colaboradores." tour="wfm.my-team" data-tour="my-team-header">
        <x-slot:actions>
            <flux:select wire:model.live="selectedTeam" placeholder="Filtrar por Equipo" class="!w-56">
                <flux:select.option value="">Todos los equipos</flux:select.option>
                @foreach($teams as $team)
                    <flux:select.option value="{{ $team->id }}">
                        {{ $team->name }} - {{ $team->supervisor?->name ?? 'Sin Coordinador' }}
                    </flux:select.option>
                @endforeach
            </flux:select>
            <flux:input type="date" wire:model.live="date" class="!w-40" />
            <flux:button wire:click="exportSchedule" variant="subtle" icon="arrow-down-tray" size="sm">Horario</flux:button>
            <flux:button wire:click="exportIncidents" variant="subtle" icon="arrow-down-tray" size="sm">Incidencias</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    @if($currentTeam)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
            <span class="font-bold text-slate-950">{{ $currentTeam->name }}</span>
            <span>Responsable: {{ $currentTeam->supervisor?->name ?? 'Sin asignar' }}</span>
            <span class="tabular-nums">{{ $members->count() }} integrante(s)</span>
            <span>Actualizado: <span class="font-mono tabular-nums">{{ now()->format('H:i:s') }}</span></span>
        </div>
    @endif

    {{-- Resumen del equipo --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-6" aria-label="Resumen del equipo">
        <x-wfm.kpi :value="$members->count()" label="Total colaboradores" icon="users" />
        <x-wfm.kpi :value="$scheduledToday" :label="'Programados hoy'" :comparison="'de ' . $members->count() . ' integrantes'" icon="calendar" color="info" />
        <x-wfm.kpi :value="$connectedNow" label="Conectados ahora" :comparison="$scheduledToday . ' programados hoy'" icon="check-badge" color="success" />
        <x-wfm.kpi :value="$exceptionsCount" label="Excepciones semana" icon="exclamation-triangle" :color="$exceptionsCount > 0 ? 'warning' : 'default'" />
        <x-wfm.kpi :value="$pendingCount" label="Solicitudes pendientes" :comparison="$pendingCount > 0 ? 'requieren seguimiento' : 'sin pendientes'" icon="inbox" :color="$pendingCount > 0 ? 'warning' : 'default'" />
        <x-wfm.kpi :value="$recentSwaps->count()" label="Cambios recientes" icon="arrows-right-left" />
    </div>

    @if($attentionMembers->isNotEmpty())
        <x-wfm.section title="Requieren atención" description="Colaboradores con excepciones o solicitudes pendientes esta semana">
            <div class="flex flex-wrap gap-1.5">
                @foreach($attentionMembers->take(12) as $am)
                    <button type="button" wire:click="showMember({{ $am->id }})" class="inline-flex items-center gap-1.5 rounded-[4px] border border-amber-200 bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition-colors">
                        <flux:icon name="exclamation-triangle" size="xs" />
                        {{ $am->full_name }}
                    </button>
                @endforeach
                @if($attentionMembers->count() > 12)
                    <span class="text-xs text-slate-500 self-center">+{{ $attentionMembers->count() - 12 }} más en el listado</span>
                @endif
            </div>
        </x-wfm.section>
    @endif

    {{-- Sec 2 · Listado de colaboradores --}}
    <x-wfm.section title="Colaboradores" :description="$members->count() . ' en tu ámbito visible'">
        <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
            <div class="min-w-0 flex-1 sm:basis-64">
                <flux:input wire:model.live.debounce.400ms="search" placeholder="Buscar por nombre o identificador…" icon="magnifying-glass" aria-label="Buscar colaboradores" />
            </div>
            <div class="w-full sm:w-44">
                <flux:select wire:model.live="stateFilter" aria-label="Filtrar por estado operativo">
                    <flux:select.option value="">Todos los estados</flux:select.option>
                    <flux:select.option value="connected">Conectados</flux:select.option>
                    <flux:select.option value="disconnected">Desconectados</flux:select.option>
                </flux:select>
            </div>
            <div class="w-full sm:w-48">
                <flux:select wire:model.live="situationFilter" aria-label="Filtrar por situación">
                    <flux:select.option value="">Todas las situaciones</flux:select.option>
                    <flux:select.option value="programado">Programado</flux:select.option>
                    <flux:select.option value="libre">Libre hoy</flux:select.option>
                    <flux:select.option value="excepcion">Con excepción</flux:select.option>
                    <flux:select.option value="pendiente">Con pendiente</flux:select.option>
                </flux:select>
            </div>
            <div class="flex items-center gap-2">
                <flux:button variant="outline" size="sm" wire:click="$set('sortDir', '{{ $sortDir === 'asc' ? 'desc' : 'asc' }}')" icon="{{ $sortDir === 'asc' ? 'arrow-up' : 'arrow-down' }}" aria-label="Cambiar orden" />
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Limpiar</flux:button>
            </div>
        </div>

        @php $visible = 0; @endphp
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-wfm-surface-border">
                        <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-wfm-surface-muted min-w-[200px]">Colaborador</th>
                        <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-wfm-surface-muted">Horario hoy</th>
                        <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-wfm-surface-muted">Estado actual</th>
                        <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-wfm-surface-muted">Novedades</th>
                        <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-wfm-surface-muted">Situación</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                        @php
                            $st = $statesByEmployee[$member->id] ?? ['state' => 'OFFLINE', 'reason' => null, 'connected' => false];
                            $todayAssignment = $assignments->get($member->id)?->firstWhere('day_of_week', $todayDow);
                            $memberExceptions = $exceptions->get($member->id) ?? collect();
                            $memberPending = collect($pendingRequests[$member->id] ?? []);
                            if ($situationFilter === 'programado' && !$todayAssignment) continue;
                            if ($situationFilter === 'libre' && $todayAssignment) continue;
                            if ($situationFilter === 'excepcion' && $memberExceptions->isEmpty()) continue;
                            if ($situationFilter === 'pendiente' && $memberPending->isEmpty()) continue;
                            if ($stateFilter === 'connected' && !$st['connected']) continue;
                            if ($stateFilter === 'disconnected' && $st['connected']) continue;
                            $visible++;
                            $situation = $memberExceptions->isNotEmpty() ? 'excepcion' : ($memberPending->isNotEmpty() ? 'pendiente' : ($todayAssignment ? 'programado' : 'libre'));
                        @endphp
                        <tr class="border-b border-wfm-surface-border hover:bg-wfm-surface-hover transition-colors cursor-pointer" wire:click="showMember({{ $member->id }})">
                            <td class="py-2 px-3">
                                <div class="flex items-center gap-2">
                                    <flux:avatar :name="$member->full_name" :initials="$member->initials" size="xs" />
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-wfm-navy-800 dark:text-white truncate">{{ $member->full_name }}</p>
                                        <p class="text-[10px] text-wfm-surface-muted">{{ $member->position?->name ?? '—' }} · #{{ $member->employee_number ?? $member->id }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2 px-3">
                                @if($todayAssignment)
                                    <span class="text-[11px] font-semibold tabular-nums">{{ \Carbon\Carbon::parse($todayAssignment->start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($todayAssignment->end_time)->format('H:i') }}</span>
                                    <p class="text-[9px] text-wfm-surface-muted uppercase">{{ $todayAssignment->schedule->name ?? '' }}</p>
                                @else
                                    <span class="text-[11px] text-wfm-surface-muted italic">Libre</span>
                                @endif
                            </td>
                            <td class="py-2 px-3">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full {{ $st['connected'] ? 'bg-wfm-success' : 'bg-slate-300' }}"></span>
                                    <span class="font-mono text-[11px]">{{ $st['state'] }}</span>
                                    @if($st['reason'])
                                        <span class="text-[9px] text-wfm-surface-muted">({{ $st['reason'] }})</span>
                                    @endif
                                </span>
                            </td>
                            <td class="py-2 px-3">
                                <div class="flex flex-wrap gap-1">
                                    @if($memberExceptions->isNotEmpty())
                                        <flux:badge size="xs" color="amber">{{ $memberExceptions->count() }} exc.</flux:badge>
                                    @endif
                                    @if($memberPending->isNotEmpty())
                                        <flux:badge size="xs" variant="subtle">{{ $memberPending->count() }} pend.</flux:badge>
                                    @endif
                                    @if($memberExceptions->isEmpty() && $memberPending->isEmpty())
                                        <span class="text-[11px] text-wfm-surface-muted">—</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2 px-3">
                                @if($situation === 'excepcion')
                                    <x-wfm.agent-status status="exception" label="Con excepción" size="xs" />
                                @elseif($situation === 'pendiente')
                                    <x-wfm.agent-status status="break" label="Con pendiente" size="xs" />
                                @elseif($situation === 'programado')
                                    <x-wfm.agent-status status="available" label="Programado" size="xs" />
                                @else
                                    <span class="text-[11px] text-wfm-surface-muted">Libre hoy</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12">
                                <x-wfm.empty icon="users" message="No se encontraron miembros en este equipo o alcance." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-[11px] text-slate-500 tabular-nums">{{ $visible }} de {{ $members->count() }} visibles</p>
    </x-wfm.section>

    {{-- Sec 3 · Planilla semanal + novedades --}}
    <x-wfm.section title="Planilla Semanal" data-tour="my-team-planilla" description="Clic en un día para registrar una incidencia">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-wfm-surface-border">
                        <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-wfm-surface-muted min-w-[180px]">Empleado</th>
                        @foreach($days as $day)
                            <th class="py-2 px-3 font-semibold text-[10px] uppercase tracking-wider text-center {{ $day->isToday() ? 'text-wfm-info' : 'text-wfm-surface-muted' }}">
                                <div class="flex flex-col">
                                    <span>{{ $day->isoFormat('ddd') }}</span>
                                    <span class="text-[9px]">{{ $day->format('d/m') }}</span>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                        <tr class="border-b border-wfm-surface-border hover:bg-wfm-surface-hover transition-colors">
                            <td class="py-2 px-3">
                                <button type="button" wire:click="showMember({{ $member->id }})" class="flex items-center gap-2 text-left">
                                    <flux:avatar :name="$member->full_name" :initials="$member->initials" size="xs" />
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-wfm-navy-800 dark:text-white truncate hover:underline">{{ $member->full_name }}</p>
                                        <p class="text-[10px] text-wfm-surface-muted">{{ $member->position?->name }}</p>
                                    </div>
                                </button>
                            </td>
                            @foreach($days as $day)
                                @php
                                    $dayOfWeek = $day->dayOfWeekIso;
                                    $assignment = $assignments->get($member->id)?->firstWhere('day_of_week', $dayOfWeek);
                                    $dayExceptions = $exceptions->get($member->id)?->filter(fn ($ex) => $day->between($ex->start_at->startOfDay(), $ex->end_at->endOfDay())) ?? collect();
                                    $dayPending = ($pendingRequests[$member->id] ?? collect())->filter(fn ($req) => $day->between($req->start_time->startOfDay(), $req->end_time->endOfDay()));
                                @endphp
                                <td class="py-1.5 px-1 text-center cursor-pointer hover:bg-wfm-surface-hover"
                                    wire:click="openIncidentModal({{ $member->id }}, '{{ $day->toDateString() }}')">
                                    <div class="flex flex-col gap-0.5 items-center">
                                        @foreach($dayExceptions as $ex)
                                            <div wire:click.stop="editIncident({{ $ex->id }})"
                                                class="px-2 py-0.5 rounded text-[9px] font-bold uppercase truncate max-w-[90px] cursor-pointer hover:brightness-95"
                                                style="background-color: {{ $ex->reason?->color ?? '#ef4444' }}20; color: {{ $ex->reason?->color ?? '#ef4444' }}; border: 1px solid {{ $ex->reason?->color ?? '#ef4444' }}40;"
                                                title="{{ $ex->reason?->name }}: {{ $ex->remarks }}">
                                                {{ $ex->reason?->name }}
                                            </div>
                                        @endforeach

                                        @foreach($dayPending as $pending)
                                            <div class="px-2 py-0.5 rounded text-[9px] font-bold uppercase truncate max-w-[90px] border border-dashed border-wfm-surface-muted bg-wfm-surface/50"
                                                title="Solicitud Pendiente: {{ $pending->type }}">
                                                {{ $pending->type }}
                                                <span class="block text-[7px] italic text-wfm-surface-muted">Pendiente</span>
                                            </div>
                                        @endforeach

                                        @if($dayExceptions->isEmpty() && $dayPending->isEmpty())
                                            @if($assignment)
                                                @php
                                                    $startTime = $assignment->start_time ? $assignment->start_time->format('H:i') : ($assignment->schedule?->start_time ? Carbon\Carbon::parse($assignment->schedule->start_time)->format('H:i') : '--:--');
                                                    $endTime = $assignment->end_time ? $assignment->end_time->format('H:i') : ($assignment->schedule?->end_time ? Carbon\Carbon::parse($assignment->schedule->end_time)->format('H:i') : '--:--');
                                                @endphp
                                                <div>
                                                    <span class="text-[11px] font-semibold">{{ $startTime }} - {{ $endTime }}</span>
                                                    @if($assignment->schedule)
                                                        <p class="text-[8px] text-wfm-surface-muted uppercase">{{ $assignment->schedule->name }}</p>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-[10px] text-wfm-surface-muted italic">Libre</span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12">
                                <x-wfm.empty icon="users" message="No se encontraron miembros en este equipo o alcance." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-wfm.section>

    <div data-tour="my-team-sidebars" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-wfm.section title="Solicitudes de Cambio (Swaps)" class="h-full">
            @forelse($recentSwaps as $swap)
                <div class="flex items-center justify-between gap-2 p-3 rounded border border-wfm-surface-border bg-wfm-surface/50 mb-2 last:mb-0">
                    <div class="flex items-center gap-3 min-w-0">
                        @php $requesterEmployee = $swap->requester?->employee; $recipientEmployee = $swap->recipient?->employee; @endphp
                        <div class="flex -space-x-2 shrink-0">
                            <flux:avatar initials="{{ $requesterEmployee?->initials ?? '??' }}" size="xs" class="ring-2 ring-white" />
                            <flux:avatar initials="{{ $recipientEmployee?->initials ?? '??' }}" size="xs" class="ring-2 ring-white" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-wfm-navy-800 dark:text-white truncate">{{ $requesterEmployee?->first_name ?? $swap->requester?->name }} ⇄ {{ $recipientEmployee?->first_name ?? $swap->recipient?->name }}</p>
                            <p class="text-[10px] text-wfm-surface-muted tabular-nums">{{ $swap->requested_date->format('d/m/Y') }}</p>
                        </div>
                    </div>
                    <x-wfm.agent-status :status="match($swap->status) { 'pending' => 'break', 'accepted' => 'available', 'approved' => 'available', 'rejected' => 'busy', default => 'offline' }" :label="$swap->status" size="xs" />
                </div>
            @empty
                <p class="text-xs text-wfm-surface-muted italic">No hay solicitudes de cambio recientes en tu equipo.</p>
            @endforelse
            <a href="{{ route('schedules.swap-management') }}" wire:navigate class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-[#006398] hover:underline">Gestionar cambios <flux:icon name="chevron-right" size="xs" /></a>
        </x-wfm.section>

        <x-wfm.section title="Permisos y Ausencias Próximas" class="h-full">
            @forelse($upcomingExceptions as $leave)
                <div class="flex items-center justify-between gap-2 p-3 rounded border border-wfm-surface-border bg-wfm-surface/50 mb-2 last:mb-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <flux:avatar :name="$leave->employee->full_name" :initials="$leave->employee->initials" size="xs" />
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-wfm-navy-800 dark:text-white truncate">{{ $leave->employee->full_name }}</p>
                            <p class="text-[10px] text-wfm-surface-muted tabular-nums">{{ ucfirst($leave->type) }} ({{ $leave->start_time->format('d/m') }})</p>
                        </div>
                    </div>
                    <x-wfm.agent-status :status="match($leave->status) { 'pending' => 'break', 'approved' => 'available', 'rejected' => 'busy', default => 'offline' }" :label="$leave->status" size="xs" />
                </div>
            @empty
                <p class="text-xs text-wfm-surface-muted italic">No hay ausencias programadas para los próximos 7 días.</p>
            @endforelse
            <a href="{{ route('schedules.leave-management') }}" wire:navigate class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-[#006398] hover:underline">Gestionar permisos <flux:icon name="chevron-right" size="xs" /></a>
        </x-wfm.section>
    </div>

    {{-- Sec 4 · Disponibilidad e impacto --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-wfm.section title="Distribución por estado" description="Situación operativa actual del equipo" class="h-full">
            @php
                $buckets = ['En atención' => 0, 'Disponible' => 0, 'Post-llamada' => 0, 'Reservado' => 0, 'No disponible' => 0, 'Pausa' => 0, 'Desconectado' => 0];
                foreach ($statesByEmployee as $s) {
                    $state = $s['state'];
                    if ($state === 'TALKING') $buckets['En atención']++;
                    elseif ($state === 'READY') $buckets['Disponible']++;
                    elseif (in_array($state, ['WORK', 'ACW'], true)) $buckets['Post-llamada']++;
                    elseif ($state === 'RESERVED') $buckets['Reservado']++;
                    elseif (in_array($state, ['NOT_READY', 'NOT READY'], true)) $buckets['No disponible']++;
                    elseif (str_contains($state, 'LUNCH') || str_contains($state, 'ALMUERZO') || str_contains($state, 'BREAK') || str_contains($state, 'DESCANSO')) $buckets['Pausa']++;
                    else $buckets['Desconectado']++;
                }
                $notProgrammed = $members->count() - $scheduledToday;
                $distTotal = max(array_sum($buckets), 1);
                $bucketColors = ['En atención' => 'bg-wfm-info', 'Disponible' => 'bg-wfm-success', 'Post-llamada' => 'bg-purple-500', 'Reservado' => 'bg-cyan-500', 'No disponible' => 'bg-amber-400', 'Pausa' => 'bg-orange-400', 'Desconectado' => 'bg-slate-300'];
            @endphp
            <div class="space-y-2 text-xs">
                @foreach($buckets as $label => $count)
                    @php $pct = round(($count / $distTotal) * 100, 1); @endphp
                    <div class="flex items-center gap-2 p-1.5 bg-wfm-surface rounded">
                        <span class="w-28 shrink-0 text-wfm-navy-700 font-medium truncate">{{ $label }}</span>
                        <div class="flex-1 h-2 bg-wfm-surface-border rounded-full overflow-hidden">
                            <div class="h-full rounded-full {{ $bucketColors[$label] }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="font-mono text-wfm-navy-700 w-10 text-right tabular-nums">{{ $count }}</span>
                        <span class="text-wfm-surface-muted w-12 text-right tabular-nums">{{ $pct }}%</span>
                    </div>
                @endforeach
            </div>
            <p class="mt-2 text-[11px] text-slate-600">Programados hoy: <strong class="tabular-nums">{{ $scheduledToday }}</strong> · Conectados: <strong class="tabular-nums">{{ $connectedNow }}</strong> · Sin programación hoy: <strong class="tabular-nums">{{ max($notProgrammed, 0) }}</strong>@if($exceptionsCount > 0) · <span class="text-amber-700 font-medium">{{ $exceptionsCount }} excepción(es) esta semana reducen la dotación efectiva</span>@endif.</p>
        </x-wfm.section>

        <x-wfm.section title="Cobertura por hora" description="Programados hoy por franja" class="h-full">
            @php $covMax = max($coverage['hours'] ?? [1]); @endphp
            @if(empty($coverage['hours']) || array_sum($coverage['hours']) === 0)
                <x-wfm.empty icon="calendar" message="Sin programación para este día." class="h-40" />
            @else
                <div class="overflow-x-auto pb-1">
                    <div class="flex items-end gap-1 min-w-[420px] h-32">
                        @foreach($coverage['hours'] as $hour => $count)
                            <div class="flex-1 flex flex-col items-center gap-1 min-w-0">
                                <span class="text-[9px] font-mono text-wfm-surface-muted tabular-nums">{{ $count }}</span>
                                <div class="w-full rounded-sm {{ $count === 0 ? 'bg-wfm-danger/30' : 'bg-[#006398]/80' }}" style="height: {{ max(4, ($count / max($covMax, 1)) * 88) }}px;" title="{{ sprintf('%02d:00', $hour) }} — {{ $count }} programados"></div>
                                <span class="text-[8px] text-wfm-surface-muted font-mono">{{ sprintf('%02d', $hour) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @if(!empty($coverage['empty_hours']))
                    <p class="mt-2 text-[11px] text-wfm-danger font-medium">Sin dotación: {{ implode(', ', array_map(fn($hh) => sprintf('%02d:00', $hh), $coverage['empty_hours'])) }}</p>
                @else
                    <p class="mt-2 text-[11px] text-wfm-success font-medium">Sin brechas de cobertura hoy</p>
                @endif
            @endif
        </x-wfm.section>
    </div>

    {{-- Detalle del colaborador --}}
    <flux:modal name="member-details" class="w-full max-w-2xl space-y-4">
        @if(!empty($memberDetail))
            @php
                $dm = $memberDetail['member'];
                $dmState = $statesByEmployee[$dm->id] ?? ['state' => 'OFFLINE', 'reason' => null, 'connected' => false];
            @endphp
            <div>
                <flux:heading size="lg">{{ $dm->full_name }}</flux:heading>
                <flux:subheading>{{ $dm->position?->name ?? '—' }} · {{ $dm->team?->name ?? '—' }} · Supervisor: {{ $dm->team?->supervisor?->name ?? 'Sin asignar' }}</flux:subheading>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="rounded-[4px] border border-[#006398]/25 bg-[#006398]/5 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-[#006398] mb-1">Turno de hoy</p>
                    @if($memberDetail['todayAssignment'])
                        <p class="text-sm font-bold tabular-nums">{{ \Carbon\Carbon::parse($memberDetail['todayAssignment']->start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($memberDetail['todayAssignment']->end_time)->format('H:i') }}</p>
                        <p class="text-[11px] text-slate-500">{{ $memberDetail['todayAssignment']->schedule->name ?? '' }}</p>
                    @else
                        <p class="text-xs text-slate-500">Día libre / sin programación</p>
                    @endif
                </div>
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-1">Situación actual</p>
                    <p class="text-sm font-bold font-mono">{{ $dmState['state'] }}{{ $dmState['reason'] ? ' · ' . $dmState['reason'] : '' }}</p>
                    <p class="text-[11px] text-slate-500">Hora real de entrada y tardanzas: no disponible en el sistema.</p>
                </div>
            </div>
            <div class="rounded-[4px] border border-slate-200 p-3">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-2">Novedades de la semana</p>
                @if($memberDetail['exceptions']->isEmpty() && $memberDetail['pending']->isEmpty() && $memberDetail['leaves']->isEmpty())
                    <p class="text-xs text-slate-500">Sin novedades registradas.</p>
                @else
                    <ul class="space-y-1.5 text-xs">
                        @foreach($memberDetail['exceptions'] as $ex)
                            <li class="flex justify-between gap-2"><span><strong>{{ $ex->reason?->name ?? 'Excepción' }}</strong> · <span class="tabular-nums">{{ $ex->start_at->format('d/m H:i') }}–{{ $ex->end_at->format('H:i') }}</span></span><flux:badge size="xs" color="amber">Incidencia</flux:badge></li>
                        @endforeach
                        @foreach($memberDetail['pending'] as $p)
                            <li class="flex justify-between gap-2"><span><strong>Permiso {{ ucfirst($p->type) }}</strong> · <span class="tabular-nums">{{ $p->start_time->format('d/m H:i') }}</span></span><flux:badge size="xs" variant="subtle">Pendiente</flux:badge></li>
                        @endforeach
                        @foreach($memberDetail['leaves']->take(5) as $lv)
                            <li class="flex justify-between gap-2"><span><strong>Permiso {{ ucfirst($lv->type) }}</strong> · <span class="tabular-nums">{{ $lv->start_time->format('d/m H:i') }}</span></span><flux:badge size="xs" :variant="$lv->status === 'approved' ? 'success' : ($lv->status === 'rejected' ? 'danger' : 'warning')">{{ ucfirst($lv->status) }}</flux:badge></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @if($memberDetail['swaps']->isNotEmpty())
                <div class="rounded-[4px] border border-slate-200 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500 mb-2">Cambios de turno recientes</p>
                    <ul class="space-y-1.5 text-xs">
                        @foreach($memberDetail['swaps'] as $sw)
                            <li class="flex justify-between gap-2"><span>{{ $sw->requester?->employee?->first_name ?? '—' }} ⇄ {{ $sw->recipient?->employee?->first_name ?? '—' }} · <span class="tabular-nums">{{ $sw->start_date->format('d/m/Y') }}</span></span><flux:badge size="xs" variant="subtle">{{ ucfirst($sw->status) }}</flux:badge></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="subtle">Cerrar</flux:button></flux:modal.close>
            </div>
        @endif
    </flux:modal>

    <flux:modal name="incident-modal" class="w-full max-w-lg">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('Registrar Incidente / Novedad') }}</flux:heading>
                <flux:subheading>{{ __('Modificar el estado del turno para el día seleccionado.') }}</flux:subheading>
            </div>

            <form wire:submit="saveIncident" class="space-y-4">
                <flux:select wire:model="incidentForm.reason_id" label="{{ __('Motivo / Incidente') }}" placeholder="{{ __('Seleccionar motivo') }}">
                    @foreach($reasons as $reason)
                        <flux:select.option value="{{ $reason->id }}">{{ $reason->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="incidentForm.reason_id" />

                <flux:checkbox wire:model.live="incidentForm.is_full_day" label="{{ __('Día Completo') }}" />

                @if(!$incidentForm->is_full_day)
                    <div class="grid grid-cols-2 gap-4">
                        <flux:input type="time" wire:model="incidentForm.start_time" label="{{ __('Hora Inicio') }}" />
                        <flux:input type="time" wire:model="incidentForm.end_time" label="{{ __('Hora Fin') }}" />
                    </div>
                @endif

                <flux:textarea wire:model="incidentForm.remarks" label="{{ __('Observaciones / Justificación') }}" placeholder="{{ __('Detalles adicionales...') }}" />

                <div class="flex gap-2 justify-end">
                    @if($incidentForm->id)
                        <flux:spacer />
                        <flux:button variant="danger" icon="trash" wire:click="deleteIncident" wire:confirm="{{ __('¿Estás seguro de eliminar este registro?') }}">
                            {{ __('Eliminar') }}
                        </flux:button>
                    @endif
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Cancelar') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary">{{ __('Guardar Novedad') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
