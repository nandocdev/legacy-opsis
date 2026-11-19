<div class="rounded-md border border-[#e5eeff] p-3 sm:p-4 mb-4" style="background-color: #eff4ff;">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4">
        <!-- Título y hora de referencia -->
        <div class="flex items-center justify-between lg:justify-start gap-4 sm:gap-6">
            <div class="flex items-center gap-2 min-w-0">
                <flux:icon name="squares-2x2" class="w-5 h-5 text-[#006398] flex-shrink-0" />
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-bold text-slate-950 truncate">Torre de Control</h1>
                    <p class="text-xs text-slate-500 truncate">Supervisión y monitoreo de la operación</p>
                </div>
            </div>

            <div class="hidden md:flex items-center gap-3 text-sm text-slate-600">
                <span class="font-medium text-slate-800">{{ $todayLabel }}</span>
                <span class="text-slate-300">|</span>
                <flux:icon name="clock" class="w-4 h-4" />
                <span class="font-medium tabular-nums" title="Hora de referencia de los datos mostrados">Ref: {{ $currentTime ?? '00:00' }}</span>
            </div>

            <div class="flex md:hidden items-center gap-1.5 text-xs text-slate-500 font-mono tabular-nums">
                <flux:icon name="clock" class="w-3.5 h-3.5" />
                <span>{{ $currentTime ?? '00:00' }}</span>
            </div>
        </div>

        <!-- Controles globales -->
        <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
            @if (in_array($role, ['wfm', 'chief', 'supervisor']))
                <div class="flex items-center gap-1.5 flex-1 sm:flex-none min-w-[120px]">
                    <span class="text-xs font-semibold text-slate-500">Scope:</span>
                    <flux:select size="sm" wire:model.live="scope" class="w-full sm:w-28">
                        <option value="all">Todos</option>
                        <option value="team">Por equipo</option>
                    </flux:select>
                </div>
            @endif

            @if ($scope === 'team' && count($teams) > 0)
                <div class="flex items-center gap-1.5 flex-1 sm:flex-none min-w-[140px]">
                    <span class="text-xs font-semibold text-slate-500">Equipo:</span>
                    <flux:select size="sm" wire:model.live="teamId" class="w-full sm:w-40">
                        <option value="">Seleccionar</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </flux:select>
                </div>
            @endif

            <div class="flex items-center gap-1.5 flex-1 sm:flex-none">
                <span class="text-xs font-semibold text-slate-500">Refresh:</span>
                <flux:select size="sm" wire:model.live="refreshInterval" class="w-full sm:w-24">
                    <option value="30">30 s</option>
                    <option value="60">60 s</option>
                    <option value="120">2 min</option>
                </flux:select>
            </div>

            <flux:button size="sm" wire:click="$dispatch('control-tower-refresh')" icon="arrow-path" class="!p-1.5" title="Actualizar ahora">
                <span class="sr-only">Actualizar</span>
            </flux:button>

            <x-wfm.tour-button :tour="'operations.control-tower'" />
        </div>
    </div>
</div>
