<x-wfm.widget title="Incidencias recientes" description="Últimas incidencias de asistencia registradas" icon="exclamation-circle" :flush="true">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] border-collapse">
            <thead class="bg-wfm-canvas border-b border-wfm-hairline">
                <tr>
                    <th scope="col" class="table-wfm-head-cell text-left">Agente</th>
                    <th scope="col" class="table-wfm-head-cell text-left">Tipo</th>
                    <th scope="col" class="table-wfm-head-cell text-left">Fecha / hora</th>
                    <th scope="col" class="table-wfm-head-cell text-center">Estado</th>
                    <th scope="col" class="table-wfm-head-cell text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-wfm-hairline bg-white">
                @forelse($recentIncidents as $incident)
                    @php $pending = $incident->status === 'Pendiente'; @endphp
                    <tr class="table-wfm-row-hover transition-colors">
                        <td class="table-wfm-cell font-semibold text-slate-900">{{ $incident->first_name }} {{ $incident->last_name }}</td>
                        <td class="table-wfm-cell text-slate-700">{{ $incident->type }}</td>
                        <td class="table-wfm-cell text-slate-600">
                            <span class="tabular-nums">{{ \Carbon\Carbon::parse($incident->created_at)->format('d/m/Y H:i') }}</span>
                            <span class="type-body-dense text-slate-400">({{ \Carbon\Carbon::parse($incident->created_at)->diffForHumans() }})</span>
                        </td>
                        <td class="table-wfm-cell text-center">
                            @if($pending)
                                <span class="badge-wfm-no-adherente">Pendiente</span>
                            @else
                                <span class="badge-wfm-adherente">Justificada</span>
                            @endif
                        </td>
                        <td class="table-wfm-cell text-right">
                            @if($pending)
                                <flux:button wire:click="justify('{{ $incident->id }}')" size="xs" variant="outline" icon="check">Justificar</flux:button>
                            @else
                                <span class="inline-flex items-center gap-1 type-body-dense text-emerald-700">
                                    <flux:icon name="check-circle" class="h-4 w-4" aria-hidden="true" />
                                    Resuelta
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-wfm.empty icon="exclamation-circle" message="Sin incidencias" description="No hay incidencias de asistencia registradas." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-wfm.widget>
