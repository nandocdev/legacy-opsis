<div class="space-y-4">
    @if(!$embedded)
    <x-wfm.page-header title="Importar Horario por CSV" description="Semana del {{ $week->week_start_date->format('d M') }} al {{ $week->week_end_date->format('d M, Y') }}" tour="wfm.import-weekly">
        <x-slot:actions>
            <flux:button href="{{ route('schedules.planning.board', ['week' => $week->id]) }}" icon="arrow-left" variant="ghost" wire:navigate>Volver</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>
    @endif

    {{-- Formato de archivo --}}
    <x-wfm.section title="Seleccionar archivo" description="Carga un archivo CSV con los horarios de los agentes y define los días correspondientes del periodo semanal.">
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div data-tour="import-weekly-file">
                    <flux:input type="file" wire:model.live="csvFile" accept=".csv,.txt" label="Archivo CSV" />
                    <flux:error name="csvFile" />
                </div>
                <flux:field>
                    <flux:label>Delimitador</flux:label>
                    <flux:select wire:model.live="delimiter" aria-label="Delimitador del archivo">
                        <flux:select.option value="auto">Automático</flux:select.option>
                        <flux:select.option value=",">Coma (,)</flux:select.option>
                        <flux:select.option value=";">Punto y coma (;)</flux:select.option>
                        <flux:select.option value="tab">Tabulación</flux:select.option>
                        <flux:select.option value="|">Pipe (|)</flux:select.option>
                    </flux:select>
                </flux:field>
                <flux:field>
                    <flux:label>Perfil de columnas</flux:label>
                    <flux:select wire:model.live="layout" aria-label="Perfil de columnas">
                        <flux:select.option value="auto">Automático</flux:select.option>
                        <flux:select.option value="estandar">Estándar (usuario, centro, jornada, horario, almuerzo, descanso)</flux:select.option>
                        <flux:select.option value="explicito">Explícito (entrada, salida y pausas con inicio/fin)</flux:select.option>
                    </flux:select>
                </flux:field>
            </div>
            <div wire:loading wire:target="csvFile,delimiter,layout" class="text-xs text-[#006398] font-medium">Procesando archivo…</div>

            @if(!empty($parseNotices))
                <div class="space-y-1.5">
                    @foreach($parseNotices as $notice)
                        <div @class([
                            'rounded-[4px] border px-2.5 py-1.5 text-[11px]',
                            'border-rose-200 bg-rose-50 text-rose-800' => ($notice['level'] ?? '') === 'error',
                            'border-amber-200 bg-amber-50 text-amber-800' => ($notice['level'] ?? '') === 'warning',
                            'border-slate-200 bg-slate-50 text-slate-600' => !in_array($notice['level'] ?? '', ['error', 'warning'], true),
                        ])>{{ $notice['message'] }}</div>
                    @endforeach
                </div>
            @endif

            @if(!empty($importedData))
                @php $summary = $this->validationSummary(); @endphp
                {{-- Resumen de validación --}}
                <div class="flex flex-wrap items-center gap-2 rounded-[4px] border border-slate-200 bg-white px-3 py-2 text-xs">
                    <span class="font-bold text-slate-800 tabular-nums">{{ $summary['total'] }} filas</span>
                    <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold"><span class="size-2 rounded-full bg-emerald-500"></span>{{ $summary['valid'] }} válidas</span>
                    <span class="inline-flex items-center gap-1 text-amber-700 font-semibold"><span class="size-2 rounded-full bg-amber-400"></span>{{ $summary['warnings'] }} con advertencias</span>
                    <span class="inline-flex items-center gap-1 text-rose-700 font-semibold"><span class="size-2 rounded-full bg-rose-500"></span>{{ $summary['errors'] }} con errores</span>
                    @if($summary['errors'] > 0)
                        <flux:button size="xs" variant="ghost" wire:click="discardInvalidRows">Descartar filas con error</flux:button>
                        <span class="text-[11px] text-slate-500">Debe corregir o descartar los errores antes de aplicar.</span>
                    @endif
                </div>

                <div data-tour="import-weekly-days" class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Días a aplicar</p>
                        <p class="text-xs text-slate-500">Selecciona los días sobre los que se escribirá la planificación.</p>
                    </div>
                </div>
                <div class="flex gap-4 flex-wrap mb-4">
                    @foreach($days as $dayNum => $dayName)
                        <flux:checkbox wire:model="importSelectedDays" value="{{ $dayNum }}" label="{{ $dayName }}" />
                    @endforeach
                </div>

                <div data-tour="import-weekly-preview" class="border-t border-slate-200 pt-4">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-sm font-semibold text-slate-800">Previsualización</p>
                        <x-wfm.adherence-badge :value="count($importedData)" target="0" size="xs" />
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-md max-h-96">
                        <x-wfm.table :headers="['Usuario', 'Centro / Unidad', 'Jornada', 'Entrada', 'Salida', 'Ini Almuerzo', 'Fin Almuerzo', 'Ini Descanso', 'Fin Descanso', 'Estado', '']" compact>
                            @foreach($importedData as $index => $row)
                                @php
                                    $rowErrors = array_values(array_filter($row['issues'] ?? [], fn ($i) => ($i['level'] ?? '') === 'error'));
                                    $rowWarnings = array_values(array_filter($row['issues'] ?? [], fn ($i) => ($i['level'] ?? '') === 'warning'));
                                @endphp
                                <flux:table.row :key="$row['id']" class="{{ count($rowErrors) > 0 ? '!bg-rose-50/60' : (count($rowWarnings) > 0 ? '!bg-amber-50/60' : '') }} {{ !$row['user_exists'] ? '!bg-slate-50' : '' }}">
                                    <flux:table.cell>
                                        <div class="flex flex-col gap-0.5">
                                            <span class="text-xs">{{ strtolower($row['usuario']) }}</span>
                                            @if(!$row['user_exists'])
                                                <x-wfm.agent-status status="busy" label="No encontrado" size="xs" />
                                            @endif
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell><flux:input wire:model="importedData.{{ $index }}.centro" size="sm" class="!w-28" placeholder="Centro" /></flux:table.cell>
                                    <flux:table.cell class="text-xs">{{ $row['jornada'] }}</flux:table.cell>
                                    <flux:table.cell><flux:input type="time" wire:model="importedData.{{ $index }}.entrada" size="sm" class="!w-24" /></flux:table.cell>
                                    <flux:table.cell>
                                        @if($detectedLayout === 'explicito')
                                            <flux:input type="time" wire:model="importedData.{{ $index }}.salida" size="sm" class="!w-24" />
                                        @else
                                            <span class="font-mono text-xs tabular-nums">{{ $row['salida'] ?? '—' }}</span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell><flux:input type="time" wire:model="importedData.{{ $index }}.ini_almuerzo" size="sm" class="!w-24" /></flux:table.cell>
                                    <flux:table.cell>
                                        @if($detectedLayout === 'explicito')
                                            <flux:input type="time" wire:model="importedData.{{ $index }}.fin_almuerzo" size="sm" class="!w-24" />
                                        @else
                                            <span class="font-mono text-xs tabular-nums">{{ $row['fin_almuerzo'] ?? '—' }}</span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell><flux:input type="time" wire:model="importedData.{{ $index }}.ini_descanso" size="sm" class="!w-24" /></flux:table.cell>
                                    <flux:table.cell>
                                        @if($detectedLayout === 'explicito')
                                            <flux:input type="time" wire:model="importedData.{{ $index }}.fin_descanso" size="sm" class="!w-24" />
                                        @else
                                            <span class="font-mono text-xs tabular-nums">{{ $row['fin_descanso'] ?? '—' }}</span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        @if(count($rowErrors) > 0)
                                            <flux:badge size="xs" color="red">Error</flux:badge>
                                        @elseif(count($rowWarnings) > 0)
                                            <flux:badge size="xs" color="amber">Aviso</flux:badge>
                                        @else
                                            <flux:badge size="xs" color="green">Válida</flux:badge>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <flux:button wire:click="removeImportedRow({{ $index }})" variant="ghost" size="sm" icon="trash" aria-label="Quitar fila {{ $index + 1 }}" />
                                    </flux:table.cell>
                                </flux:table.row>
                                @if(count($row['issues'] ?? []) > 0)
                                    <flux:table.row :key="$row['id'] . '-issues'">
                                        <flux:table.cell colspan="11" class="!py-1">
                                            <ul class="space-y-0.5">
                                                @foreach($row['issues'] as $issue)
                                                    <li class="flex items-start gap-1.5 text-[11px] {{ ($issue['level'] ?? '') === 'error' ? 'text-rose-700' : 'text-amber-700' }}">
                                                        <flux:icon :name="($issue['level'] ?? '') === 'error' ? 'x-circle' : 'exclamation-triangle'" size="xs" class="mt-0.5 shrink-0" />
                                                        <span>{{ $issue['message'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endif
                            @endforeach
                        </x-wfm.table>
                    </div>
                </div>
            @endif

            @if(!empty($lastApplyResult))
                <div class="rounded-[4px] border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-xs space-y-1.5">
                    <p class="font-bold text-emerald-800">Resultado confirmado (verificación posterior sobre datos persistidos)</p>
                    <p class="text-emerald-700 tabular-nums">
                        {{ $lastApplyResult['created'] }} creada(s) · {{ $lastApplyResult['updated'] }} actualizada(s) ·
                        {{ $lastApplyResult['verified_assignments'] }} asignación(es) verificadas en {{ $lastApplyResult['verified_employees'] }} colaborador(es).
                    </p>
                    @if(!$lastApplyResult['fully_verified'])
                        <p class="text-amber-700 font-semibold">Advertencia: lo verificado es menor que lo aplicado. Revise la semana antes de publicar.</p>
                    @endif
                    @if(!empty($lastApplyResult['skipped']))
                        <ul class="space-y-0.5">
                            @foreach(array_slice($lastApplyResult['skipped'], 0, 10) as $skip)
                                <li class="text-amber-700">Omitida <span class="font-mono">{{ $skip['usuario'] }}</span>: {{ $skip['motivo'] }}</li>
                            @endforeach
                            @if(count($lastApplyResult['skipped']) > 10)
                                <li class="text-amber-700">… y {{ count($lastApplyResult['skipped']) - 10 }} más.</li>
                            @endif
                        </ul>
                    @endif
                </div>
            @endif

            <div class="flex flex-wrap justify-between items-center gap-3 pt-4 border-t border-slate-200">
                <p class="text-[11px] text-slate-500">
                    @if(!empty($importedData))
                        @php $summary = $this->validationSummary(); @endphp
                        Archivo procesado: {{ $summary['valid'] + $summary['warnings'] }} fila(s) válida(s) pendientes de aplicar (no persistidas aún).
                        @if($summary['errors'] > 0)
                            <span class="text-rose-700 font-semibold">{{ $summary['errors'] }} con errores bloquean la aplicación.</span>
                        @endif
                    @elseif(empty($lastApplyResult))
                        Cargue un archivo CSV para previsualizar los registros.
                    @endif
                </p>
                <div class="flex justify-end gap-3">
                    @if($embedded)
                        <span class="text-[11px] text-slate-400 self-center">Volver con la pestaña del tablero.</span>
                    @else
                        <flux:button variant="ghost" href="{{ route('schedules.planning.board', ['week' => $week->id]) }}" wire:navigate>Cancelar</flux:button>
                    @endif
                    @if(!empty($importedData))
                        <flux:button wire:click="applyImport" variant="primary" icon="check" wire:loading.attr="disabled" :disabled="$this->validationSummary()['errors'] > 0">
                            <span wire:loading.remove wire:target="applyImport">Aplicar horario</span>
                            <span wire:loading wire:target="applyImport">Aplicando…</span>
                        </flux:button>
                    @endif
                </div>
            </div>
        </div>
    </x-wfm.section>
</div>
