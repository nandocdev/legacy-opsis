<div class="flex flex-col h-full gap-4 overflow-hidden">
    <x-wfm.widget title="Vista visual del día" description="05:00 - 18:00" icon="clock" bodyClass="p-3.5">
        <div class="flex flex-wrap gap-x-3 gap-y-1.5 type-body-dense text-slate-500 mb-3">
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-sm bg-blue-600" aria-hidden="true"></span>Talking</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-sm bg-emerald-600" aria-hidden="true"></span>Ready</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-sm bg-rose-600" aria-hidden="true"></span>Not Ready</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-sm bg-slate-600" aria-hidden="true"></span>Reserved</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-sm bg-amber-500" aria-hidden="true"></span>Work/Break</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-sm bg-slate-400" aria-hidden="true"></span>Logged-in</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-sm bg-slate-900" aria-hidden="true"></span>Logout</span>
        </div>

        <div class="relative h-4 bg-slate-100 rounded overflow-hidden border border-wfm-hairline" style="border-radius:4px" aria-label="Barra de actividad diaria">
            @foreach($barSegments as $segment)
                <div
                    class="absolute h-full {{ $segment['color'] }} hover:brightness-95 cursor-help group"
                    style="left: {{ $segment['left'] }}%; width: {{ $segment['width'] }}%;"
                    title="{{ $segment['label'] }}: {{ $segment['time'] }}"
                >
                    <span class="sr-only">{{ $segment['label'] }} {{ $segment['time'] }}</span>
                </div>
            @endforeach

            @php
                $now = now();
                $startWin = $now->copy()->startOfDay()->addHours(5);
                $endWin = $now->copy()->startOfDay()->addHours(18);
                $isWithin = $now->between($startWin, $endWin);
                $nowPos = $isWithin ? (($now->diffInMinutes($startWin)) / $endWin->diffInMinutes($startWin)) * 100 : -1;
            @endphp

            @if($nowPos >= 0)
                <div class="absolute top-0 h-full border-l-2 border-white shadow-sm z-20 pointer-events-none" style="left: {{ $nowPos }}%">
                    <div class="absolute -top-1 -left-1 w-2 h-2 bg-white rounded-full border border-slate-400"></div>
                </div>
            @endif
        </div>

        <div class="flex justify-between mt-2 type-body-dense text-slate-400 tabular-nums">
            <span>05:00</span><span>08:00</span><span>11:00</span><span>14:00</span><span>18:00</span>
        </div>
    </x-wfm.widget>

    <x-wfm.widget title="Detalle de actividades" description="Eventos y estados registrados" icon="list-bullet" bodyClass="p-0" :flush="true" class="flex-1 min-h-0">
        <div class="overflow-y-auto max-h-[560px] p-3.5">
            <div class="relative">
                <div class="absolute left-[11px] top-0 bottom-0 w-px bg-wfm-hairline"></div>
                <div class="space-y-1.5">
                    @php $lastHour = null; @endphp
                    @forelse($timeline as $item)
                        @php $currentHour = \Carbon\Carbon::parse($item->startTime)->format('H:00'); @endphp

                        @if($lastHour !== $currentHour)
                            <div class="relative z-10 flex items-center gap-3 pt-3 pb-1">
                                <div class="w-6 h-6 rounded bg-white border border-wfm-hairline flex items-center justify-center" style="border-radius:4px">
                                    <span class="text-[9px] font-bold text-slate-500 tabular-nums">{{ explode(':', $currentHour)[0] }}</span>
                                </div>
                                <span class="type-label-caps text-slate-400">{{ $currentHour }}</span>
                            </div>
                            @php $lastHour = $currentHour; @endphp
                        @endif

                        <div class="relative z-10 flex items-start gap-3 group">
                            <div class="mt-2 w-6 flex justify-center">
                                <div class="w-2 h-2 rounded-sm {{ $item->isCurrent ? 'bg-wfm-operational animate-pulse' : ($item->isReal ? 'bg-slate-400' : 'border border-slate-300 bg-white') }}"></div>
                            </div>

                            <div class="flex-1 rounded border border-wfm-hairline bg-white p-3 hover:border-wfm-strong transition-colors" style="border-radius:4px">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <flux:badge :color="$item->color" variant="subtle" size="sm">{{ $item->label }}</flux:badge>
                                        @if($item->isReal)
                                            <span class="badge-wfm-neutral">Real</span>
                                        @endif
                                        @if($item->isCurrent)
                                            <span class="type-label-caps text-wfm-operational">Actual</span>
                                        @endif
                                    </div>
                                    <span class="type-body-dense font-mono tabular-nums text-slate-500">{{ $item->displayTime }}</span>
                                </div>

                                @if($item->description)
                                    <p class="type-body-dense text-slate-500">{{ $item->description }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-wfm.empty icon="calendar-days" message="Sin actividades registradas" description="No hay actividades registradas para hoy." />
                    @endforelse
                </div>
            </div>
        </div>
    </x-wfm.widget>
</div>
