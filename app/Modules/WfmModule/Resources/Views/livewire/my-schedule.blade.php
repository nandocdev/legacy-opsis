<div class="space-y-4 sm:space-y-5 flex-1 flex flex-col" style="background-color: transparent;">

    {{-- ============================================================
         A. ENCABEZADO + NAVEGACIÓN SEMANAL
         ============================================================ --}}
    @php
        $orderedIds = $weeks->pluck('id')->values();
        $pos = $orderedIds->search($currentWeek?->id);
        $olderId = ($pos !== false) ? ($orderedIds[$pos + 1] ?? null) : null;
        $newerId = ($pos !== false && $pos > 0) ? $orderedIds[$pos - 1] : null;
        $todayStr = \Illuminate\Support\Carbon::now()->toDateString();
        $isCurrentWeek = $currentWeek
            && $todayStr >= $currentWeek->week_start_date->toDateString()
            && $todayStr <= $currentWeek->week_end_date->toDateString();
        $todayWeekId = $weeks->first(fn($w) => $todayStr >= $w->week_start_date->toDateString()
            && $todayStr <= $w->week_end_date->toDateString())?->id;

        // Resumen semanal (solo presentación, con datos ya cargados)
        $totalMinutes = 0;
        $workDays = 0;
        $pauseCount = 0;
        $nextShift = null;
        if ($currentWeek) {
            foreach ($days as $num => $name) {
                $a = $assignments[$num] ?? null;
                if ($a) {
                    $workDays++;
                    try {
                        $s = \Illuminate\Support\Carbon::parse($a->start_time);
                        $e = \Illuminate\Support\Carbon::parse($a->end_time);
                        if ($e->lessThan($s)) { $e->addDay(); }
                        $totalMinutes += $s->diffInMinutes($e);
                    } catch (\Throwable $th) {}
                    if (!empty($a->lunch_start_time)) { $pauseCount++; }
                    if (!empty($a->break_start_time)) { $pauseCount++; }
                    $dateStr = $currentWeek->week_start_date->copy()->addDays($num - 1)->toDateString();
                    if ($nextShift === null && $dateStr >= $todayStr) {
                        $nextShift = ['num' => $num, 'name' => $name, 'date' => $dateStr, 'assignment' => $a];
                    }
                }
            }
        }
        $freeDays = $currentWeek ? (7 - $workDays) : 0;
        $totalHoursLabel = $totalMinutes >= 60
            ? number_format(intdiv($totalMinutes, 60)) . 'h ' . str_pad((string) ($totalMinutes % 60), 2, '0', STR_PAD_LEFT) . 'm'
            : $totalMinutes . ' min';

        // Datos del día seleccionado (reutilizados en detalle + timeline)
        $dayAssignment = $currentWeek ? ($assignments[$selectedDay] ?? null) : null;
        $selectedDate = $currentWeek ? $currentWeek->week_start_date->copy()->addDays($selectedDay - 1) : null;
        $selectedDayException = ($currentWeek && $selectedDate)
            ? $exceptions->first(fn($ex) => $selectedDate->copy()->startOfDay()->between(
                $ex->start_at->copy()->startOfDay(), $ex->end_at->copy()->endOfDay()))
            : null;

        // Eventos cronológicos de la jornada seleccionada
        $timeline = [];
        $toMin = fn($t) => \Illuminate\Support\Carbon::parse($t)->hour * 60 + \Illuminate\Support\Carbon::parse($t)->minute;
        if ($dayAssignment && !$selectedDayException) {
            try {
                $timeline[] = ['kind' => 'start', 'label' => 'Inicio de jornada', 'at' => $dayAssignment->start_time, 'min' => $toMin($dayAssignment->start_time)];
                if (!empty($dayAssignment->break_start_time)) {
                    $timeline[] = ['kind' => 'break', 'label' => 'Descanso', 'at' => $dayAssignment->break_start_time, 'end' => $dayAssignment->break_end_time ?? null, 'min' => $toMin($dayAssignment->break_start_time)];
                }
                if (!empty($dayAssignment->lunch_start_time)) {
                    $timeline[] = ['kind' => 'lunch', 'label' => 'Almuerzo', 'at' => $dayAssignment->lunch_start_time, 'end' => $dayAssignment->lunch_end_time ?? null, 'min' => $toMin($dayAssignment->lunch_start_time)];
                }
                foreach ($intradayActivities as $ia) {
                    $rs = $ia->getRangeStart();
                    if ($rs) {
                        $timeline[] = ['kind' => 'activity', 'label' => $ia->activityType->name ?? 'Actividad', 'at' => $rs->format('H:i'), 'end' => $ia->getRangeEnd()?->format('H:i'), 'min' => $rs->hour * 60 + $rs->minute, 'color' => $ia->activityType->color ?? '#006398', 'productive' => $ia->activityType->is_productive ?? null];
                    }
                }
                $timeline[] = ['kind' => 'end', 'label' => 'Fin de jornada', 'at' => $dayAssignment->end_time, 'min' => $toMin($dayAssignment->end_time)];
                usort($timeline, fn($x, $y) => $x['min'] <=> $y['min']);
            } catch (\Throwable $th) {}
        }
        $winStart = 5 * 60;
        $winEnd = 23 * 60;
        $winSpan = $winEnd - $winStart;
    @endphp

    <div data-tour="my-schedule-header" class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <flux:heading size="xl" class="!text-slate-950">Mi Horario</flux:heading>
            <flux:subheading>Consulta tu programación laboral y actividades de la semana.</flux:subheading>
            @if($currentWeek)
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                        <flux:icon name="calendar-days" size="xs" class="text-[#006398]" />
                        {{ $currentWeek->week_start_date->translatedFormat('d M') }} – {{ $currentWeek->week_end_date->translatedFormat('d M, Y') }}
                    </span>
                    @if($currentWeek->status === 'published')
                        <flux:badge size="sm" variant="success">Publicado</flux:badge>
                    @else
                        <flux:badge size="sm" variant="subtle">Borrador</flux:badge>
                    @endif
                    @if($selectedDayException || ($dayAssignment?->swap_request_id ?? null))
                        <flux:badge size="sm" color="amber">Con cambios</flux:badge>
                    @endif
                </div>
            @endif
        </div>

        @if($currentWeek)
            <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Navegación semanal">
                <flux:button
                    variant="outline"
                    size="sm"
                    icon="chevron-left"
                    wire:click="selectWeek({{ $olderId ?? 'null' }})"
                    @disabled(!$olderId)
                    aria-label="Semana anterior" />
                <flux:dropdown>
                    <flux:button icon-trailing="chevron-down" size="sm" variant="outline" class="min-w-44 justify-between tabular-nums">
                        Semana del {{ $currentWeek->week_start_date->format('d M, Y') }}
                    </flux:button>
                    <flux:menu>
                        @foreach($weeks as $week)
                            <flux:menu.item wire:click="selectWeek({{ $week->id }})">
                                Semana del {{ $week->week_start_date->format('d M, Y') }}
                                @if($week->status === 'published')
                                    <flux:badge size="sm" variant="success" class="ml-2">Publicado</flux:badge>
                                @else
                                    <flux:badge size="sm" variant="subtle" class="ml-2">Borrador</flux:badge>
                                @endif
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
                <flux:button
                    variant="outline"
                    size="sm"
                    icon="chevron-right"
                    wire:click="selectWeek({{ $newerId ?? 'null' }})"
                    @disabled(!$newerId)
                    aria-label="Semana siguiente" />
                @if(!$isCurrentWeek && $todayWeekId)
                    <flux:button variant="primary" size="sm" icon="calendar" wire:click="selectWeek({{ $todayWeekId }})">
                        Semana actual
                    </flux:button>
                @endif
            </div>
        @endif
    </div>

    @if(!$currentWeek)
        <flux:card class="flex flex-col items-center justify-center p-8 sm:p-12 text-center !rounded-md">
            <flux:icon name="calendar" class="mb-4 size-12 text-slate-400" />
            <flux:heading>No hay semanas planificadas</flux:heading>
            <flux:subheading>Contacta a tu coordinador de WFM para más información.</flux:subheading>
        </flux:card>
    @else
        {{-- ============================================================
             B. RESUMEN SEMANAL
             ============================================================ --}}
        <div class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-3 xl:grid-cols-5" aria-label="Resumen de la semana">
            <flux:card class="p-3 !rounded-md !border-l-2 !border-l-[#006398]">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500">Horas programadas</p>
                <p class="mt-1 text-2xl font-bold text-slate-950 tabular-nums">{{ $totalHoursLabel }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $workDays }} {{ $workDays === 1 ? 'día laborable' : 'días laborables' }}</p>
            </flux:card>
            <flux:card class="p-3 !rounded-md !border-l-2 !border-l-[#006398]">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500">Días laborables</p>
                <p class="mt-1 text-2xl font-bold text-slate-950 tabular-nums">{{ $workDays }}</p>
                <p class="mt-0.5 text-xs text-slate-500">de 7 días</p>
            </flux:card>
            <flux:card class="p-3 !rounded-md !border-l-2 !border-l-slate-300">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500">Días libres</p>
                <p class="mt-1 text-2xl font-bold text-slate-950 tabular-nums">{{ $freeDays }}</p>
                <p class="mt-0.5 text-xs text-slate-500">descanso programado</p>
            </flux:card>
            <flux:card class="p-3 !rounded-md !border-l-2 !border-l-teal-500">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500">Pausas programadas</p>
                <p class="mt-1 text-2xl font-bold text-slate-950 tabular-nums">{{ $pauseCount }}</p>
                <p class="mt-0.5 text-xs text-slate-500">descansos + almuerzos</p>
            </flux:card>
            <flux:card class="col-span-2 md:col-span-1 p-3 !rounded-md !border-l-2 {{ $nextShift ? '!border-l-emerald-500' : '!border-l-slate-300' }}">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500">Próximo turno</p>
                @if($nextShift)
                    <p class="mt-1 text-base font-bold text-slate-950 tabular-nums">{{ $nextShift['name'] }} · {{ \Illuminate\Support\Carbon::parse($nextShift['assignment']->start_time)->format('H:i') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500 tabular-nums">
                        {{ \Illuminate\Support\Carbon::parse($nextShift['assignment']->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($nextShift['assignment']->end_time)->format('H:i') }}
                    </p>
                @else
                    <p class="mt-1 text-base font-bold text-slate-500">Sin turnos próximos</p>
                    <p class="mt-0.5 text-xs text-slate-400">en esta semana</p>
                @endif
            </flux:card>
        </div>

        {{-- ============================================================
             C. CALENDARIO SEMANAL
             ============================================================ --}}
        <section aria-label="Calendario semanal">
            <flux:card class="p-3 sm:p-4 !rounded-md">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <flux:heading size="sm" class="!text-slate-950">Calendario semanal</flux:heading>
                        <span class="text-xs text-slate-500 tabular-nums">Lun – Dom</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-medium text-slate-600" aria-label="Leyenda">
                        <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-[3px] bg-[#006398]" aria-hidden="true"></span>Turno</span>
                        <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-[3px] bg-teal-500" aria-hidden="true"></span>Descanso</span>
                        <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-[3px] bg-orange-400" aria-hidden="true"></span>Almuerzo</span>
                        <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-[3px] bg-violet-400" aria-hidden="true"></span>Actividad</span>
                        <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-[3px] bg-slate-300" aria-hidden="true"></span>Libre</span>
                    </div>
                </div>

                <div data-tour="my-schedule-current-day" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3 xl:grid-cols-7">
                    @foreach($days as $num => $name)
                        @php
                            $assignment = $assignments[$num] ?? null;
                            $date = $currentWeek->week_start_date->copy()->addDays($num - 1);
                            $dayEx = $exceptions->first(fn($ex) => $date->copy()->startOfDay()->between(
                                $ex->start_at->copy()->startOfDay(), $ex->end_at->copy()->endOfDay()));
                            $isToday = $todayStr === $date->toDateString();
                            $isSelected = (int) $selectedDay === (int) $num;
                            $isModified = $assignment && !empty($assignment->swap_request_id);
                            $shiftDur = null;
                            if ($assignment) {
                                try {
                                    $ss = \Illuminate\Support\Carbon::parse($assignment->start_time);
                                    $ee = \Illuminate\Support\Carbon::parse($assignment->end_time);
                                    if ($ee->lessThan($ss)) { $ee->addDay(); }
                                    $m = $ss->diffInMinutes($ee);
                                    $shiftDur = intdiv($m, 60) . 'h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) . 'm';
                                } catch (\Throwable $th) {}
                            }
                        @endphp
                        <flux:card
                            wire:click="selectDay({{ $num }})"
                            role="button"
                            tabindex="0"
                            aria-label="{{ $name }} {{ $date->format('d M') }}{{ $assignment ? ', turno ' . \Illuminate\Support\Carbon::parse($assignment->start_time)->format('H:i') : ', libre' }}{{ $isToday ? ', hoy' : '' }}"
                            @class([
                                'flex h-full cursor-pointer select-none flex-col p-2.5 transition-all duration-150 ease-out active:scale-[0.98] !rounded-md',
                                'ring-2 ring-[#006398]' => $isSelected,
                                'border-l-2 !border-l-amber-500' => $dayEx,
                                '!bg-[#eff4ff]' => !$isSelected && !$dayEx && !$assignment,
                            ])>
                            <div class="border-b border-slate-200 pb-1.5">
                                <div class="flex items-center justify-between gap-1">
                                    <span @class(['truncate text-xs font-bold sm:text-sm', 'text-[#006398]' => $isSelected, 'text-slate-950' => !$isSelected])>{{ $name }}</span>
                                    <span class="flex items-center gap-1">
                                        @if($isModified)
                                            <span class="size-1.5 rounded-full bg-amber-500" title="Horario modificado"></span>
                                        @endif
                                        @if($isToday)
                                            <flux:badge size="sm" color="blue">Hoy</flux:badge>
                                        @endif
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-500 tabular-nums">{{ $date->format('d M') }}</span>
                            </div>

                            <div class="flex flex-grow flex-col gap-1.5 pt-2">
                                @if($dayEx)
                                    <span class="inline-flex items-center rounded-[3px] border border-amber-200 bg-amber-50 px-1.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-800">
                                        {{ $dayEx->reason?->name ?? 'Excepción' }}
                                    </span>
                                    <span class="text-[11px] text-slate-500">Ausencia registrada</span>
                                @elseif($assignment)
                                    <div class="rounded-[4px] border border-[#006398]/25 bg-[#006398]/10 px-2 py-1.5" title="{{ $assignment->schedule->name ?? 'Turno' }}">
                                        <p class="flex items-center gap-1 text-xs font-bold text-[#00476e] tabular-nums">
                                            <flux:icon name="clock" size="xs" class="shrink-0" />
                                            {{ \Illuminate\Support\Carbon::parse($assignment->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($assignment->end_time)->format('H:i') }}
                                        </p>
                                        @if($shiftDur)
                                            <p class="mt-0.5 text-[11px] font-medium text-[#006398] tabular-nums">{{ $shiftDur }} · turno</p>
                                        @endif
                                    </div>
                                    @if(!empty($assignment->lunch_start_time))
                                        <p class="inline-flex items-center gap-1 text-[11px] font-semibold text-orange-700 tabular-nums" title="Almuerzo">
                                            <span class="size-2 rounded-[2px] bg-orange-400" aria-hidden="true"></span>
                                            {{ \Illuminate\Support\Carbon::parse($assignment->lunch_start_time)->format('H:i') }}{{ !empty($assignment->lunch_end_time) ? ' – ' . \Illuminate\Support\Carbon::parse($assignment->lunch_end_time)->format('H:i') : '' }}
                                        </p>
                                    @endif
                                    @if(!empty($assignment->break_start_time))
                                        <p class="inline-flex items-center gap-1 text-[11px] font-semibold text-teal-700 tabular-nums" title="Descanso">
                                            <span class="size-2 rounded-[2px] bg-teal-500" aria-hidden="true"></span>
                                            {{ \Illuminate\Support\Carbon::parse($assignment->break_start_time)->format('H:i') }}{{ !empty($assignment->break_end_time) ? ' – ' . \Illuminate\Support\Carbon::parse($assignment->break_end_time)->format('H:i') : '' }}
                                        </p>
                                    @endif
                                    @if($isModified)
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-amber-700">Modificado</p>
                                    @endif
                                @else
                                    <div class="flex flex-col items-center justify-center gap-1 py-3 text-center">
                                        <flux:icon name="moon" size="xs" class="text-slate-400" />
                                        <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Libre</span>
                                    </div>
                                @endif
                            </div>
                        </flux:card>
                    @endforeach
                </div>
            </flux:card>
        </section>

        {{-- ============================================================
             D + E + F. DETALLE + TIMELINE + ACTIVIDADES
             ============================================================ --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-5" x-data="{ tab: 'timeline' }">
            {{-- Izquierda: jornada del día --}}
            <div class="space-y-3 lg:col-span-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <flux:heading size="sm" class="!text-slate-950">
                        Jornada del {{ $days[$selectedDay] ?? '' }}
                    </flux:heading>
                    <div class="flex items-center gap-2">
                        @if($selectedDate)
                            <flux:badge variant="neutral" size="sm" class="tabular-nums">{{ $selectedDate->translatedFormat('d F, Y') }}</flux:badge>
                        @endif
                        <div class="inline-flex rounded-[4px] border border-slate-200 bg-white p-0.5" role="tablist" aria-label="Vista de jornada">
                            <button type="button" role="tab" :aria-selected="tab === 'timeline'" @click="tab = 'timeline'"
                                :class="tab === 'timeline' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100'"
                                class="rounded-[3px] px-2.5 py-1 text-xs font-semibold transition-colors">Línea de tiempo</button>
                            <button type="button" role="tab" :aria-selected="tab === 'list'" @click="tab = 'list'"
                                :class="tab === 'list' ? 'bg-[#006398] text-white' : 'text-slate-600 hover:bg-slate-100'"
                                class="rounded-[3px] px-2.5 py-1 text-xs font-semibold transition-colors">Lista</button>
                        </div>
                    </div>
                </div>

                <flux:card class="p-3 sm:p-4 !rounded-md">
                    @if($selectedDayException)
                        <div class="flex items-start gap-3 rounded-[4px] border border-amber-200 bg-amber-50 p-3">
                            <div class="rounded-[4px] bg-amber-100 p-2 text-amber-700">
                                <flux:icon name="exclamation-triangle" size="sm" />
                            </div>
                            <div class="flex-grow">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-bold uppercase tracking-tight text-amber-800">
                                        Excepción: {{ $selectedDayException->reason?->name ?? 'Registrada' }}
                                    </span>
                                    <flux:badge size="sm" color="amber">Activa</flux:badge>
                                </div>
                                <p class="mt-1 text-xs font-medium italic text-amber-700">
                                    {{ $selectedDayException->remarks ?? 'Esta ausencia ha sido registrada y prevalece sobre tu horario regular.' }}
                                </p>
                                <p class="mt-1 text-[11px] text-amber-600 tabular-nums">
                                    {{ $selectedDayException->start_at->format('d M, H:i') }} – {{ $selectedDayException->end_at->format('d M, H:i') }}
                                </p>
                            </div>
                        </div>
                    @elseif($dayAssignment)
                        {{-- F. Línea de tiempo --}}
                        <div x-show="tab === 'timeline'" x-cloak>
                            <div class="overflow-x-auto pb-1">
                                <div class="min-w-[560px]">
                                    <div class="flex justify-between text-[11px] font-semibold text-slate-500 tabular-nums" aria-hidden="true">
                                        <span>05:00</span><span>09:00</span><span>13:00</span><span>17:00</span><span>21:00</span><span>23:00</span>
                                    </div>
                                    <div class="relative mt-1 h-12 overflow-hidden rounded-[4px] border border-slate-200" style="background-color: #eff4ff;" role="img" aria-label="Línea de tiempo de la jornada">
                                        @php
                                            $sMin = $toMin($dayAssignment->start_time);
                                            $eMin = $toMin($dayAssignment->end_time);
                                            if ($eMin < $sMin) { $eMin += 24 * 60; }
                                            $clamp = fn($m) => max($winStart, min($winEnd, $m));
                                            $shiftL = ($clamp($sMin) - $winStart) / $winSpan * 100;
                                            $shiftW = max(2, ($clamp($eMin) - $clamp($sMin)) / $winSpan * 100);
                                        @endphp
                                        <div class="absolute top-2 bottom-2 rounded-[3px] bg-[#006398]/85" style="left: {{ $shiftL }}%; width: {{ $shiftW }}%;" title="Turno {{ \Illuminate\Support\Carbon::parse($dayAssignment->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($dayAssignment->end_time)->format('H:i') }}"></div>
                                        @if(!empty($dayAssignment->lunch_start_time))
                                            @php
                                                $lS = $toMin($dayAssignment->lunch_start_time);
                                                $lE = !empty($dayAssignment->lunch_end_time) ? $toMin($dayAssignment->lunch_end_time) : $lS + 60;
                                                $lL = ($clamp($lS) - $winStart) / $winSpan * 100;
                                                $lW = max(2, ($clamp($lE) - $clamp($lS)) / $winSpan * 100);
                                            @endphp
                                            <div class="absolute top-2 bottom-2 rounded-[3px] border border-orange-300 bg-orange-400" style="left: {{ $lL }}%; width: {{ $lW }}%;" title="Almuerzo"></div>
                                        @endif
                                        @if(!empty($dayAssignment->break_start_time))
                                            @php
                                                $bS = $toMin($dayAssignment->break_start_time);
                                                $bE = !empty($dayAssignment->break_end_time) ? $toMin($dayAssignment->break_end_time) : $bS + 15;
                                                $bL = ($clamp($bS) - $winStart) / $winSpan * 100;
                                                $bW = max(1.5, ($clamp($bE) - $clamp($bS)) / $winSpan * 100);
                                            @endphp
                                            <div class="absolute top-2 bottom-2 rounded-[3px] border border-teal-200 bg-teal-400" style="left: {{ $bL }}%; width: {{ $bW }}%;" title="Descanso"></div>
                                        @endif
                                        @foreach($intradayActivities as $ia)
                                            @php $rs = $ia->getRangeStart(); $re = $ia->getRangeEnd(); @endphp
                                            @if($rs && $re)
                                                @php
                                                    $aS = $rs->hour * 60 + $rs->minute;
                                                    $aE = $re->hour * 60 + $re->minute;
                                                    $aL = ($clamp($aS) - $winStart) / $winSpan * 100;
                                                    $aW = max(1.5, ($clamp($aE) - $clamp($aS)) / $winSpan * 100);
                                                @endphp
                                                <div class="absolute top-2 bottom-2 rounded-[3px] border border-white/70" style="left: {{ $aL }}%; width: {{ $aW }}%; background-color: {{ $ia->activityType->color ?? '#7c6cf0' }};" title="{{ $ia->activityType->name }}"></div>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="mt-1 flex justify-between text-[11px] font-bold text-slate-700 tabular-nums">
                                        <span class="inline-flex items-center gap-1"><flux:icon name="clock" size="xs" class="text-[#006398]" />{{ \Illuminate\Support\Carbon::parse($dayAssignment->start_time)->format('H:i') }}</span>
                                        <span class="inline-flex items-center gap-1">{{ \Illuminate\Support\Carbon::parse($dayAssignment->end_time)->format('H:i') }}<flux:icon name="clock" size="xs" class="text-[#006398]" /></span>
                                    </div>
                                </div>
                            </div>

                            <ol class="mt-3 space-y-0">
                                @foreach($timeline as $i => $ev)
                                    <li class="relative flex gap-3 pb-4 last:pb-0">
                                        @if(!$loop->last)
                                            <span class="absolute left-[13px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>
                                        @endif
                                        <span @class([
                                            'z-10 mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border',
                                            'border-[#006398]/30 bg-[#006398]/10 text-[#006398]' => in_array($ev['kind'], ['start', 'end']),
                                            'border-teal-200 bg-teal-50 text-teal-700' => $ev['kind'] === 'break',
                                            'border-orange-200 bg-orange-50 text-orange-700' => $ev['kind'] === 'lunch',
                                            'border-violet-200 bg-violet-50 text-violet-700' => $ev['kind'] === 'activity',
                                        ])>
                                            <flux:icon :name="$ev['kind'] === 'lunch' ? 'fire' : ($ev['kind'] === 'break' ? 'bolt' : ($ev['kind'] === 'activity' ? 'sparkles' : 'clock'))" size="xs" />
                                        </span>
                                        <div class="flex flex-1 flex-wrap items-center justify-between gap-1 pt-1">
                                            <div>
                                                <p class="text-[13px] font-semibold text-slate-900">{{ $ev['label'] }}</p>
                                                @if(($ev['kind'] ?? null) === 'activity' && isset($ev['productive']))
                                                    <p class="text-[11px] text-slate-500">{{ $ev['productive'] ? 'Productiva' : 'No productiva' }}</p>
                                                @endif
                                            </div>
                                            <p class="text-xs font-bold text-slate-700 tabular-nums">
                                                {{ is_string($ev['at']) && strlen($ev['at']) >= 5 ? \Illuminate\Support\Carbon::parse($ev['at'])->format('H:i') : '' }}{{ !empty($ev['end']) ? ' – ' . \Illuminate\Support\Carbon::parse($ev['end'])->format('H:i') : '' }}
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- Lista (vista alternativa) --}}
                        <div x-show="tab === 'list'" x-cloak class="space-y-2.5">
                            <div class="flex items-start gap-3 rounded-[4px] border border-[#006398]/20 bg-[#006398]/5 p-3">
                                <div class="rounded-[4px] bg-[#006398]/10 p-2 text-[#006398]">
                                    <flux:icon name="clock" size="sm" />
                                </div>
                                <div class="flex-grow">
                                    <div class="flex flex-wrap items-center justify-between gap-1">
                                        <span class="text-sm font-bold text-slate-900">Turno principal</span>
                                        <span class="text-xs font-semibold text-slate-700 tabular-nums">
                                            {{ \Illuminate\Support\Carbon::parse($dayAssignment->start_time)->format('H:i') }} – {{ \Illuminate\Support\Carbon::parse($dayAssignment->end_time)->format('H:i') }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500">{{ $dayAssignment->schedule->name ?? 'Programación asignada' }}</p>
                                </div>
                            </div>
                            @if($dayAssignment->lunch_start_time)
                                <div class="flex items-start gap-3 rounded-[4px] border border-orange-200 bg-orange-50/60 p-3">
                                    <div class="rounded-[4px] bg-orange-100 p-2 text-orange-700">
                                        <flux:icon name="fire" size="sm" />
                                    </div>
                                    <div class="flex-grow">
                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                            <span class="text-sm font-bold text-slate-900">Almuerzo</span>
                                            <span class="text-xs font-semibold text-orange-800 tabular-nums">
                                                {{ \Illuminate\Support\Carbon::parse($dayAssignment->lunch_start_time)->format('H:i') }}{{ $dayAssignment->lunch_end_time ? ' – ' . \Illuminate\Support\Carbon::parse($dayAssignment->lunch_end_time)->format('H:i') : '' }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500">Receso programado</p>
                                    </div>
                                </div>
                            @endif
                            @if($dayAssignment->break_start_time)
                                <div class="flex items-start gap-3 rounded-[4px] border border-teal-200 bg-teal-50/60 p-3">
                                    <div class="rounded-[4px] bg-teal-100 p-2 text-teal-700">
                                        <flux:icon name="bolt" size="sm" />
                                    </div>
                                    <div class="flex-grow">
                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                            <span class="text-sm font-bold text-slate-900">Descanso</span>
                                            <span class="text-xs font-semibold text-teal-800 tabular-nums">
                                                {{ \Illuminate\Support\Carbon::parse($dayAssignment->break_start_time)->format('H:i') }}{{ $dayAssignment->break_end_time ? ' – ' . \Illuminate\Support\Carbon::parse($dayAssignment->break_end_time)->format('H:i') : '' }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500">Receso corto</p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- E. Actividades programadas del día --}}
                        @if($intradayActivities->isNotEmpty())
                            <div class="mt-4 border-t border-slate-200 pt-3">
                                <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.08em] text-slate-500">
                                    Actividades programadas · {{ $intradayActivities->count() }}
                                </p>
                                <div class="space-y-2">
                                    @foreach($intradayActivities as $activity)
                                        @php
                                            $aS = $activity->getRangeStart();
                                            $aE = $activity->getRangeEnd();
                                            $dur = ($aS && $aE) ? $aS->diffInMinutes($aE) : null;
                                        @endphp
                                        <div class="flex items-start gap-3 rounded-[4px] border border-slate-200 bg-white p-2.5">
                                            <div class="rounded-[4px] p-2" style="background-color: {{ $activity->activityType->color }}1a; color: {{ $activity->activityType->color }}">
                                                <flux:icon name="sparkles" size="sm" />
                                            </div>
                                            <div class="flex-grow">
                                                <div class="flex flex-wrap items-center justify-between gap-1">
                                                    <span class="text-[13px] font-bold text-slate-900">{{ $activity->activityType->name }}</span>
                                                    <span class="text-xs font-semibold text-slate-600 tabular-nums">
                                                        {{ $aS?->format('H:i') ?? '—' }} – {{ $aE?->format('H:i') ?? '—' }}{{ $dur !== null ? ' · ' . $dur . ' min' : '' }}
                                                    </span>
                                                </div>
                                                <p class="text-xs text-slate-500">{{ $activity->activityType->is_productive ? 'Productiva' : 'No productiva' }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="flex flex-col items-center justify-center py-8 text-center">
                            <span class="flex size-12 items-center justify-center rounded-full" style="background-color: #eff4ff;">
                                <flux:icon name="moon" size="sm" class="text-slate-400" />
                            </span>
                            <flux:heading size="sm" class="mt-3">Día libre</flux:heading>
                            <flux:subheading>No hay actividades programadas para este día.</flux:subheading>
                        </div>
                    @endif
                </flux:card>
            </div>

            {{-- Derecha: D. Detalle del turno + solicitudes --}}
            <div class="space-y-3 lg:col-span-2">
                <flux:card class="p-3 sm:p-4 !rounded-md !border-t-2 !border-t-[#006398]">
                    <flux:heading size="sm" class="!text-slate-950">Detalle del turno</flux:heading>
                    @if($dayAssignment && !$selectedDayException && $selectedDate)
                        @php
                            try {
                                $ds = \Illuminate\Support\Carbon::parse($dayAssignment->start_time);
                                $de = \Illuminate\Support\Carbon::parse($dayAssignment->end_time);
                                if ($de->lessThan($ds)) { $de->addDay(); }
                                $dm = $ds->diffInMinutes($de);
                                $durLabel = intdiv($dm, 60) . 'h ' . str_pad((string) ($dm % 60), 2, '0', STR_PAD_LEFT) . 'm';
                            } catch (\Throwable $th) { $durLabel = '—'; }
                        @endphp
                        <dl class="mt-3 space-y-2.5 text-[13px]">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Fecha</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">{{ $selectedDate->translatedFormat('l, d F Y') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Inicio</dt>
                                <dd class="font-bold text-slate-900 tabular-nums">{{ \Illuminate\Support\Carbon::parse($dayAssignment->start_time)->format('H:i') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Finalización</dt>
                                <dd class="font-bold text-slate-900 tabular-nums">{{ \Illuminate\Support\Carbon::parse($dayAssignment->end_time)->format('H:i') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Duración total</dt>
                                <dd class="font-bold text-[#006398] tabular-nums">{{ $durLabel }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Descanso</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">
                                    @if($dayAssignment->break_start_time)
                                        {{ \Illuminate\Support\Carbon::parse($dayAssignment->break_start_time)->format('H:i') }}{{ $dayAssignment->break_end_time ? ' – ' . \Illuminate\Support\Carbon::parse($dayAssignment->break_end_time)->format('H:i') : '' }}
                                    @else — @endif
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Almuerzo</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">
                                    @if($dayAssignment->lunch_start_time)
                                        {{ \Illuminate\Support\Carbon::parse($dayAssignment->lunch_start_time)->format('H:i') }}{{ $dayAssignment->lunch_end_time ? ' – ' . \Illuminate\Support\Carbon::parse($dayAssignment->lunch_end_time)->format('H:i') : '' }}
                                    @else — @endif
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Actividades</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">{{ $intradayActivities->count() }} programada(s)</dd>
                            </div>
                            <div class="flex items-start justify-between gap-2">
                                <dt class="shrink-0 text-slate-500">Observaciones</dt>
                                <dd class="text-right font-medium text-slate-700">{{ $dayAssignment->schedule->description ?? 'Sin observaciones.' }}</dd>
                            </div>
                        </dl>
                        @if(!empty($dayAssignment->swap_request_id))
                            <p class="mt-3 rounded-[4px] border border-amber-200 bg-amber-50 px-2.5 py-2 text-xs font-medium text-amber-800">
                                Este turno fue modificado por un intercambio aprobado.
                            </p>
                        @endif
                    @elseif($selectedDayException)
                        <p class="mt-2 text-[13px] text-slate-600">
                            Día con excepción <strong>{{ $selectedDayException->reason?->name }}</strong>. No aplica detalle de turno regular.
                        </p>
                    @else
                        <p class="mt-2 text-[13px] text-slate-500">Selecciona un día laborable para ver el detalle del turno sin perder el contexto de la semana.</p>
                    @endif
                </flux:card>

                <div data-tour="my-schedule-actions" class="space-y-2">
                    <flux:heading size="sm" class="!text-slate-950">Solicitudes y trámites</flux:heading>
                    <a href="{{ route('schedules.swap-request') }}" wire:navigate class="block">
                        <flux:card class="group cursor-pointer p-3 transition-colors hover:bg-slate-50 !rounded-md">
                            <div class="flex items-center gap-3">
                                <div class="rounded-[4px] bg-slate-100 p-2.5 transition-colors group-hover:bg-[#006398]/10 group-hover:text-[#006398]">
                                    <flux:icon name="arrows-right-left" size="sm" />
                                </div>
                                <div class="flex-grow">
                                    <flux:heading size="sm">Cambio de turno</flux:heading>
                                    <flux:subheading size="xs">Solicita intercambiar tu turno con un compañero</flux:subheading>
                                </div>
                                <flux:icon name="chevron-right" size="xs" class="text-slate-400" />
                            </div>
                        </flux:card>
                    </a>
                    <a href="{{ route('schedules.leave-request', ['type' => 'cuatrimestral']) }}" wire:navigate class="block">
                        <flux:card class="group cursor-pointer p-3 transition-colors hover:bg-slate-50 !rounded-md">
                            <div class="flex items-center gap-3">
                                <div class="rounded-[4px] bg-slate-100 p-2.5 transition-colors group-hover:bg-[#006398]/10 group-hover:text-[#006398]">
                                    <flux:icon name="calendar-days" size="sm" />
                                </div>
                                <div class="flex-grow">
                                    <flux:heading size="sm">Permiso cuatrimestral</flux:heading>
                                    <flux:subheading size="xs">Gestiona tu día de permiso por cuatrimestre</flux:subheading>
                                </div>
                                <flux:icon name="chevron-right" size="xs" class="text-slate-400" />
                            </div>
                        </flux:card>
                    </a>
                    <a href="{{ route('schedules.leave-request', ['type' => 'compensatory']) }}" wire:navigate class="block">
                        <flux:card class="group cursor-pointer p-3 transition-colors hover:bg-slate-50 !rounded-md">
                            <div class="flex items-center gap-3">
                                <div class="rounded-[4px] bg-slate-100 p-2.5 transition-colors group-hover:bg-[#006398]/10 group-hover:text-[#006398]">
                                    <flux:icon name="sparkles" size="sm" />
                                </div>
                                <div class="flex-grow">
                                    <flux:heading size="sm">Permiso compensatorio</flux:heading>
                                    <flux:subheading size="xs">Solicita tiempo por horas extra trabajadas</flux:subheading>
                                </div>
                                <flux:icon name="chevron-right" size="xs" class="text-slate-400" />
                            </div>
                        </flux:card>
                    </a>
                    <p class="pt-1 text-xs text-slate-500">Puedes ver el estado de tus solicitudes en el menú lateral.</p>
                </div>
            </div>
        </div>
    @endif
</div>
