<div class="rounded-md border border-wfm-hairline bg-wfm-soft px-3.5 py-3 sm:px-4" style="border-radius:6px">
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4 min-w-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded bg-white border border-wfm-hairline text-wfm-operational" style="border-radius:4px">
                    <flux:icon name="squares-2x2" class="h-4 w-4" />
                </div>
                <div class="min-w-0">
                    <p class="type-label-caps text-slate-500">Operations</p>
                    <h1 class="type-headline-lg text-wfm-command truncate">Torre de Control</h1>
                    <p class="type-body-dense text-slate-500 truncate">Supervisión operativa, cobertura y excepciones en tiempo real.</p>
                </div>
            </div>

            <div class="hidden md:flex items-center gap-2 text-xs text-slate-500 sm:pl-1">
                <span class="font-medium text-slate-700">{{ $todayLabel }}</span>
                <span class="text-slate-300" aria-hidden="true">|</span>
                <flux:icon name="clock" class="h-3.5 w-3.5" />
                <span class="tabular-nums font-medium" title="Hora de referencia de los datos mostrados">Ref: {{ $currentTime ?? '00:00' }}</span>
            </div>

            <div class="flex md:hidden items-center gap-1.5 text-xs text-slate-500 tabular-nums">
                <flux:icon name="clock" class="h-3.5 w-3.5" />
                <span>Ref: {{ $currentTime ?? '00:00' }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            @if (in_array($role, ['wfm', 'chief', 'supervisor']))
                <label class="flex items-center gap-1.5 min-w-[140px] flex-1 sm:flex-none">
                    <span class="type-label-caps text-slate-500 shrink-0">Alcance</span>
                    <flux:select size="sm" wire:model.live="scope" class="w-full sm:w-32" aria-label="Alcance">
                        <option value="all">Todos</option>
                        <option value="team">Por equipo</option>
                    </flux:select>
                </label>
            @endif

            @if ($scope === 'team' && count($teams) > 0)
                <label class="flex items-center gap-1.5 min-w-[160px] flex-1 sm:flex-none">
                    <span class="type-label-caps text-slate-500 shrink-0">Equipo</span>
                    <flux:select size="sm" wire:model.live="teamId" class="w-full sm:w-44" aria-label="Equipo">
                        <option value="">Seleccionar</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </flux:select>
                </label>
            @endif

            <label class="flex items-center gap-1.5 min-w-[130px] flex-1 sm:flex-none">
                <span class="type-label-caps text-slate-500 shrink-0">Refresh</span>
                <flux:select size="sm" wire:model.live="refreshInterval" class="w-full sm:w-24" aria-label="Intervalo de actualización">
                    <option value="30">30 s</option>
                    <option value="60">60 s</option>
                    <option value="120">2 min</option>
                </flux:select>
            </label>

            <flux:button size="sm" variant="outline" wire:click="$dispatch('control-tower-refresh')" icon="arrow-path" aria-label="Actualizar datos">
                <span class="hidden sm:inline">Actualizar</span>
            </flux:button>

            <x-wfm.tour-button :tour="'operations.control-tower'" />
        </div>
    </div>
</div>
