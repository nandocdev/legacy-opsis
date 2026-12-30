<div class="space-y-4 flex-1 flex flex-col">
    {{-- Encabezado + contexto --}}
    <div data-tour="workspace-header" class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <flux:heading size="xl">Planificación semanal</flux:heading>
                <x-wfm.tour-button :tour="'wfm-planning-workspace'" />
            </div>
            <flux:subheading>Organiza y administra los horarios de los equipos y colaboradores.</flux:subheading>
            @if($week)
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                        <flux:icon name="calendar-days" size="xs" class="text-[#006398]" />
                        {{ $week->week_start_date->format('d M') }} – {{ $week->week_end_date->format('d M, Y') }}
                    </span>
                    @if($week->status === 'published')
                        <flux:badge size="sm" variant="success">Publicada{{ $week->published_at ? ' · ' . $week->published_at->format('d/m H:i') : '' }}</flux:badge>
                    @else
                        <flux:badge size="sm" variant="subtle">Borrador</flux:badge>
                    @endif
                    @if(!empty($selectedUnitResponsible))
                        <flux:badge size="sm" color="zinc">Responsable: {{ $selectedUnitResponsible->employeeFullName }}</flux:badge>
                    @endif
                    @if(!empty($validation))
                        @if($staleValidation)
                            <flux:badge size="sm" color="amber">Validación desactualizada</flux:badge>
                        @else
                            <flux:badge size="sm" variant="success">Validada {{ $validation['ran_at'] ?? '' }}</flux:badge>
                        @endif
                    @endif
                </div>
            @endif
        </div>

        @if($week)
            <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Navegación de semanas">
                <flux:button variant="outline" size="sm" icon="chevron-left" wire:click="stepWeek(-1)" aria-label="Semana anterior" />
                <flux:select wire:model.live="weekId" wire:change="selectWeek($event.target.value)" aria-label="Seleccionar semana" class="min-w-44">
                    @foreach($weeks as $w)
                        <flux:select.option value="{{ $w->id }}">{{ $w->week_start_date->format('d M, Y') }} · {{ ucfirst($w->status) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:button variant="outline" size="sm" icon="chevron-right" wire:click="stepWeek(1)" aria-label="Semana siguiente" />
                <a href="{{ route('schedules.planning') }}" wire:navigate class="text-[11px] font-semibold text-[#006398] hover:underline">Todas las semanas</a>
            </div>
        @endif
    </div>

    @if(!$week)
        <flux:card class="flex flex-col items-center justify-center p-8 text-center !rounded-md">
            <flux:icon name="calendar" class="mb-4 size-12 text-slate-400" />
            <flux:heading>No hay semanas de planificación</flux:heading>
            <flux:subheading>Cree la primera semana desde el listado de semanas.</flux:subheading>
            <a href="{{ route('schedules.planning') }}" wire:navigate><flux:button variant="primary" size="sm" class="mt-3">Ir al listado</flux:button></a>
        </flux:card>
    @else
        <div class="flex flex-wrap items-center gap-2">
            <flux:button variant="outline" size="sm" icon="arrow-up-tray" wire:click="setTab('importar')">Importar horarios</flux:button>
            <flux:button variant="outline" size="sm" icon="check-badge" wire:click="runValidation">Validar planificación</flux:button>
            @if($week->status === 'draft')
                @can('schedules.manage')
                    <flux:button variant="primary" size="sm" icon="arrow-up-tray" wire:click="openPublish">Publicar semana</flux:button>
                @endcan
            @else
                <span class="text-[11px] text-slate-500">Semana publicada: los cambios se gestionan con el flujo vigente del backend.</span>
            @endif
            <span class="text-[11px] text-slate-400" wire:loading wire:target="runValidation,selectWeek,stepWeek">Procesando…</span>
        </div>

        @if($week->status === 'published')
            <flux:callout variant="warning" icon="exclamation-triangle">
                Semana publicada: los cambios realizados desde este tablero afectan el horario oficial. El sistema no versiona publicaciones; edite con criterio y revalide tras modificar.
            </flux:callout>
        @endif

        {{-- Indicadores --}}
        <div data-tour="workspace-kpis" class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-6" aria-label="Indicadores de planificación">
            <x-wfm.kpi :value="$kpis['considered']" label="Colaboradores considerados" icon="users" />
            <x-wfm.kpi :value="$kpis['assigned']" label="Con asignación" :comparison="$kpis['coverage'] . '% de cobertura'" icon="check-badge" color="success" />
            <x-wfm.kpi :value="$kpis['unassigned']" label="Sin asignación" icon="clock" :color="$kpis['unassigned'] > 0 ? 'warning' : 'default'" />
            <x-wfm.kpi :value="$kpis['shifts']" label="Turnos distribuidos" icon="calendar-days" color="info" />
            <x-wfm.kpi :value="$kpis['conflicts']" label="Conflictos detectados" :comparison="$kpis['validated'] ? 'última validación' : 'sin validar'" icon="exclamation-triangle" :color="$kpis['conflicts'] > 0 ? 'danger' : 'default'" />
            <x-wfm.kpi :value="$kpis['coverage'] . '%'" label="Cobertura de planificación" icon="chart-pie" :color="$kpis['coverage'] >= 80 ? 'success' : ($kpis['coverage'] >= 50 ? 'warning' : 'danger')" />
        </div>

        {{-- Tabs --}}
        <div data-tour="workspace-tabs" class="inline-flex self-start flex-wrap rounded-[4px] border border-slate-200 bg-white p-0.5" role="tablist" aria-label="Perspectivas">
            @foreach(['resumen' => 'Resumen', 'equipos' => 'Equipos', 'equipo' => 'Por equipo', 'colaboradores' => 'Colaboradores', 'importar' => 'Importar'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')"
                    class="rounded-[3px] px-3 py-1.5 text-xs font-semibold transition-colors {{ $tab === $key ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</button>
            @endforeach
        </div>

        @if($tab === 'resumen')
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <x-wfm.section title="Distribución por equipo" class="h-full">
                    @forelse($kpis['by_team'] ?? [] as $row)
                        @php $pct = $kpis['shifts'] > 0 ? round(($row['total'] / $kpis['shifts']) * 100, 1) : 0; @endphp
                        <div class="flex items-center gap-2 py-1.5 text-xs">
                            <span class="w-36 shrink-0 font-medium text-slate-700 truncate">{{ $row['team'] }}</span>
                            <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full rounded-full bg-[#006398]" style="width: {{ $pct }}%"></div></div>
                            <span class="font-mono w-10 text-right tabular-nums">{{ $row['total'] }}</span>
                            <span class="text-slate-400 w-12 text-right tabular-nums">{{ $pct }}%</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Sin asignaciones esta semana.</p>
                    @endforelse
                </x-wfm.section>
                <x-wfm.section title="Distribución por turno" class="h-full">
                    @forelse($kpis['by_shift'] ?? [] as $row)
                        @php $pct = $kpis['shifts'] > 0 ? round(($row['total'] / $kpis['shifts']) * 100, 1) : 0; @endphp
                        <div class="flex items-center gap-2 py-1.5 text-xs">
                            <span class="w-36 shrink-0 font-medium text-slate-700 truncate">{{ $row['name'] }}</span>
                            <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full rounded-full bg-[#006398]" style="width: {{ $pct }}%"></div></div>
                            <span class="font-mono w-10 text-right tabular-nums">{{ $row['total'] }}</span>
                            <span class="text-slate-400 w-12 text-right tabular-nums">{{ $pct }}%</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Sin asignaciones esta semana.</p>
                    @endforelse
                </x-wfm.section>
            </div>
            <x-wfm.section title="Estado de preparación">
                <ul class="space-y-1.5 text-xs">
                    <li class="flex justify-between gap-2"><span>Colaboradores sin asignación</span><strong class="tabular-nums">{{ $kpis['unassigned'] }}</strong></li>
                    <li class="flex justify-between gap-2"><span>Conflictos (última validación)</span><strong class="tabular-nums">{{ $kpis['conflicts'] }}</strong></li>
                    <li class="flex justify-between gap-2"><span>Validación</span><span>{{ $validation ? ('ejecutada ' . ($validation['ran_at'] ?? '') . ($staleValidation ? ' · desactualizada, reejecutar' : ' · vigente')) : 'pendiente de ejecutar' }}</span></li>
                    <li class="flex justify-between gap-2"><span>Estado de la semana</span><strong>{{ $week->status === 'published' ? 'Publicada' : 'Borrador (no es horario oficial)' }}</strong></li>
                </ul>
            </x-wfm.section>
        @endif

        @if($tab === 'equipos')
            <div wire:key="teams-{{ $week->id }}">
                <livewire:wfm.weekly-planning-teams :week="$week" :embedded="true" />
            </div>
        @endif

        @if($tab === 'equipo')
            <flux:card class="p-3 !rounded-md">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="w-full sm:w-64">
                        <flux:select wire:model.live="unitId" aria-label="Filtrar por coordinación" placeholder="Coordinación…">
                            <flux:select.option value="">Todas</flux:select.option>
                            @foreach($units as $unit)
                                <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="w-full sm:w-64">
                        <flux:select wire:model.live="teamId" aria-label="Seleccionar equipo" placeholder="Seleccione un equipo…">
                            @foreach($teams as $team)
                                <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <span class="text-[11px] text-slate-500">Distribuya turnos y edite asignaciones del equipo.</span>
                </div>
            </flux:card>
            @if($teamId && $selectedTeam)
                <div wire:key="team-{{ $week->id }}-{{ $teamId }}">
                    <livewire:wfm.team-weekly-planning :week="$week" :team="$selectedTeam" :embedded="true" />
                </div>
            @else
                <x-wfm.empty icon="user-group" message="Seleccione un equipo para ver su planificación." class="h-40" />
            @endif
        @endif

        @if($tab === 'colaboradores')
            <flux:card class="p-3 !rounded-md">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="w-full sm:w-64">
                        <flux:select wire:model.live="unitId" aria-label="Filtrar por coordinación" placeholder="Coordinación…">
                            <flux:select.option value="">Todas</flux:select.option>
                            @foreach($units as $unit)
                                <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="w-full sm:w-64">
                        <flux:select wire:model.live="teamId" aria-label="Filtrar por equipo" placeholder="Equipo…">
                            <flux:select.option value="">Todos</flux:select.option>
                            @foreach($teams as $team)
                                <flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="w-full sm:w-72">
                        <flux:select wire:model.live="employeeId" aria-label="Seleccionar colaborador" placeholder="Seleccione un colaborador…">
                            @foreach($employees as $emp)
                                <flux:select.option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->last_name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <span class="text-[11px] text-slate-500">Edición controlada por día desde la matriz individual.</span>
                </div>
            </flux:card>
            @if($employeeId && $selectedEmployee)
                <div wire:key="emp-{{ $week->id }}-{{ $employeeId }}">
                    <livewire:wfm.employee-weekly-planning :week="$week" :employee="$selectedEmployee" :embedded="true" />
                </div>
            @else
                <x-wfm.empty icon="user" message="Seleccione un colaborador para ver su matriz semanal." class="h-40" />
            @endif
        @endif

        @if($tab === 'importar')
            @can('schedules.manage')
                <div wire:key="import-{{ $week->id }}">
                    <livewire:wfm.import-weekly-schedule :week="$week" :embedded="true" />
                </div>
            @else
                <x-wfm.empty icon="lock-closed" message="No tiene permiso para importar horarios." class="h-40" />
            @endcan
        @endif

        {{-- Panel de validación --}}
        @if(!empty($validation))
            <x-wfm.section title="Resultado de la validación" description="Ejecutada {{ $validation['ran_at'] ?? '' }}{{ $staleValidation ? ' · desactualizada, reejecute tras modificar' : '' }}" data-tour="workspace-validation">
                @if(empty($validation['errors']) && empty($validation['warnings']))
                    <p class="text-xs font-medium text-emerald-700">Sin conflictos detectados por las reglas implementadas (solape turno/excepción, actividades, horarios inválidos, sin asignación).</p>
                @else
                    @if(!empty($validation['errors']))
                        <p class="mb-1 text-[11px] font-bold uppercase tracking-wide text-rose-700">Errores que impiden publicar ({{ count($validation['errors']) }})</p>
                        <ul class="mb-3 space-y-1">
                            @foreach($validation['errors'] as $e)
                                <li class="flex justify-between gap-2 rounded-[4px] border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs">
                                    <span><strong>{{ $e['employee_name'] }}</strong> · {{ $e['message'] }}</span>
                                    <span class="tabular-nums text-slate-500 shrink-0">{{ $e['date'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if(!empty($validation['warnings']))
                        <p class="mb-1 text-[11px] font-bold uppercase tracking-wide text-amber-700">Advertencias a revisar ({{ count($validation['warnings']) }})</p>
                        <ul class="space-y-1">
                            @foreach(array_slice($validation['warnings'], 0, 20) as $w)
                                <li class="flex justify-between gap-2 rounded-[4px] border border-amber-200 bg-amber-50/60 px-2.5 py-2 text-xs">
                                    <span><strong>{{ $w['employee_name'] }}</strong> · {{ $w['message'] }}</span>
                                    <span class="tabular-nums text-slate-500 shrink-0">{{ $w['date'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if(count($validation['warnings']) > 20)
                            <p class="mt-1 text-[11px] text-slate-500">+{{ count($validation['warnings']) - 20 }} advertencias más.</p>
                        @endif
                    @endif
                @endif
            </x-wfm.section>
        @endif

        {{-- Revisión pre-publicación --}}
        @php
            $revChecklist = [
                ['label' => 'Asignaciones completas', 'ok' => ($kpis['unassigned'] ?? 1) === 0, 'hint' => $kpis['unassigned'] . ' sin asignación'],
                ['label' => 'Validación vigente', 'ok' => !empty($validation) && !$staleValidation, 'hint' => !empty($validation) ? ('ejecutada ' . ($validation['ran_at'] ?? '')) : 'pendiente de ejecutar'],
                ['label' => 'Sin errores bloqueantes', 'ok' => empty($validation['errors'] ?? null) && !empty($validation), 'hint' => count($validation['errors'] ?? []) . ' errores'],
                ['label' => 'Semana en borrador', 'ok' => $week->status === 'draft', 'hint' => $week->status === 'published' ? 'ya publicada' : 'lista para publicar'],
            ];
            $revReady = $week->status === 'draft' && ($kpis['unassigned'] ?? 1) === 0 && !empty($validation) && !$staleValidation && empty($validation['errors'] ?? null);
        @endphp
        <x-wfm.section title="Revisión pre-publicación" description="Verifique que la semana está completa y consistente antes de hacerla oficial" data-tour="workspace-review">
            <ul class="space-y-1.5">
                @foreach($revChecklist as $item)
                    <li class="flex items-center justify-between gap-2 rounded-[4px] border px-2.5 py-2 text-xs {{ $item['ok'] ? 'border-emerald-200 bg-emerald-50/60' : 'border-slate-200 bg-slate-50/60' }}">
                        <span class="inline-flex items-center gap-2 font-medium {{ $item['ok'] ? 'text-emerald-800' : 'text-slate-600' }}">
                            <flux:icon name="{{ $item['ok'] ? 'check-circle' : 'clock' }}" size="xs" class="{{ $item['ok'] ? 'text-emerald-600' : 'text-slate-400' }}" />
                            {{ $item['label'] }}
                        </span>
                        <span class="text-slate-500">{{ $item['hint'] }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <flux:button variant="outline" size="sm" icon="check-badge" wire:click="runValidation">Reejecutar validación</flux:button>
                @if($week->status === 'draft')
                    @can('schedules.manage')
                        <span data-tour="workspace-publish">
                            <flux:button variant="primary" size="sm" icon="arrow-up-tray" wire:click="openPublish" :disabled="!$revReady">Publicar semana</flux:button>
                        </span>
                    @endcan
                @else
                    <span class="text-[11px] text-slate-500">Semana ya publicada.</span>
                @endif
                @if(!$revReady && $week->status === 'draft')
                    <span class="text-[11px] text-slate-500">Complete los puntos anteriores para habilitar la publicación.</span>
                @endif
            </div>
        </x-wfm.section>
    @endif

    {{-- Modal de publicación --}}
    <flux:modal name="publish-week" wire:model="showPublishModal" class="w-full max-w-lg space-y-4">
        <div>
            <flux:heading size="lg">Publicar semana</flux:heading>
            <flux:subheading>Revise el resumen antes de convertir el borrador en horario oficial.</flux:subheading>
        </div>
        <dl class="rounded-[4px] border border-slate-200 p-3 text-sm space-y-2">
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Período</dt><dd class="font-semibold tabular-nums">{{ $summary['period'] ?? '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Equipos incluidos</dt><dd class="font-semibold tabular-nums">{{ $summary['teams'] ?? 0 }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Colaboradores</dt><dd class="font-semibold tabular-nums">{{ $summary['employees'] ?? 0 }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Asignaciones</dt><dd class="font-semibold tabular-nums">{{ $summary['assignments'] ?? 0 }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Errores bloqueantes</dt><dd class="font-bold tabular-nums {{ ($summary['errors'] ?? 0) > 0 ? 'text-rose-600' : '' }}">{{ $summary['errors'] ?? 0 }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Advertencias</dt><dd class="font-semibold tabular-nums">{{ $summary['warnings'] ?? 0 }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Última validación</dt><dd class="font-semibold tabular-nums">{{ $summary['validated_at'] ?? '—' }}{{ ($summary['stale'] ?? true) ? ' (desactualizada)' : '' }}</dd></div>
        </dl>
        @if(($summary['errors'] ?? 0) > 0)
            <flux:callout variant="danger" icon="exclamation-triangle">Existen errores bloqueantes. Resuélvalos y reejecute la validación.</flux:callout>
        @elseif($summary['stale'] ?? true)
            <flux:callout variant="warning" icon="clock">La validación no está vigente. Ejecútela antes de publicar.</flux:callout>
        @endif
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="subtle" type="button">Volver</flux:button></flux:modal.close>
            <flux:button variant="primary" wire:click="publishWeek" :disabled="($summary['errors'] ?? 0) > 0">Publicar semana</flux:button>
        </div>
    </flux:modal>
</div>
