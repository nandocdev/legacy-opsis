@php
    $groups = [
        [
            'key' => 'late',
            'title' => 'Tardanzas',
            'description' => 'Entrada posterior al inicio programado más el margen configurado.',
            'badge' => 'badge-wfm-pausa',
            'symbol' => '▲',
            'badge_label' => 'Advertencia',
            'rows' => $summary->lateRows,
        ],
        [
            'key' => 'exception',
            'title' => 'Excepciones de horario',
            'description' => 'Excepciones registradas en el cronograma. No equivalen a ausencia confirmada.',
            'badge' => 'badge-wfm-critical',
            'symbol' => '◆',
            'badge_label' => 'Excepción',
            'rows' => $summary->exceptionRows,
        ],
        [
            'key' => 'incomplete',
            'title' => 'Datos incompletos',
            'description' => 'Operadores programados sin actividad o sin marcaje de entrada.',
            'badge' => 'badge-wfm-desconectado',
            'symbol' => '?',
            'badge_label' => 'Dato incompleto',
            'rows' => $summary->incompleteRows,
        ],
    ];
@endphp

<x-wfm.dashboard-card title="Excepciones e incidencias"
    description="Señales para revisión operativa agrupadas por tipo. No sustituyen una investigación ni una confirmación.">
    @if($summary->incidentsCount === 0)
        <div class="op-alert-wfm op-alert-success">
            <flux:icon.check-circle class="mt-0.5 h-4 w-4 shrink-0 text-wfm-success" />
            <div>
                <p class="type-headline-md text-slate-900">Sin incidencias detectadas</p>
                <p class="type-body-dense mt-0.5 text-slate-600">
                    No se identificaron tardanzas, excepciones registradas ni operadores programados sin actividad en el alcance consultado.
                </p>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
            @foreach($groups as $group)
                <div class="rounded border border-wfm-hairline bg-wfm-canvas/40 p-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="type-headline-md text-slate-900">{{ $group['title'] }}</p>
                            <p class="type-body-dense mt-0.5 text-slate-500">{{ $group['description'] }}</p>
                        </div>
                        <span class="{{ $group['badge'] }} shrink-0">
                            <span aria-hidden="true">{{ $group['symbol'] }}</span>
                            {{ count($group['rows']) }}
                        </span>
                    </div>

                    <div class="mt-2 space-y-1.5">
                        @forelse(array_slice($group['rows'], 0, 6) as $row)
                            <div class="flex items-start justify-between gap-2 rounded border border-wfm-hairline bg-white p-1.5">
                                <div class="min-w-0">
                                    <p class="type-body-dense truncate font-semibold text-slate-800">{{ $row['name'] }}</p>
                                    <p class="type-body-dense truncate text-slate-500">{{ $row['team'] ?: 'Sin equipo' }}</p>
                                    <p class="type-body-dense mt-0.5 text-slate-600">{{ $row['detail'] }}</p>
                                </div>
                                <button type="button"
                                    wire:click="focusEmployee({{ $row['employee_id'] }}, @js((string) $row['username']))"
                                    class="btn-wfm-ghost shrink-0 !min-h-6 !px-1.5 !py-0.5"
                                    title="Ver operador en la tabla"
                                    aria-label="Ver {{ $row['name'] }} en la tabla">
                                    <flux:icon.arrow-up-right class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        @empty
                            <p class="type-body-dense py-2 text-center text-slate-400">Sin registros en esta categoría.</p>
                        @endforelse
                    </div>

                    @if(count($group['rows']) > 6)
                        <p class="type-body-dense mt-1.5 text-slate-400">
                            +{{ count($group['rows']) - 6 }} adicionales. Usa el filtro «Solo incidencias» para verlos en la tabla.
                        </p>
                    @endif

                    <span class="sr-only">{{ $group['badge_label'] }}</span>
                </div>
            @endforeach
        </div>
    @endif
</x-wfm.dashboard-card>
