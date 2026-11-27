<div class="space-y-6">
    <x-wfm.page-header title="Evaluaciones de Calidad" description="Bandeja operativa del ciclo de evaluación." tour="quality.evaluations" data-tour="quality-header">
        <x-slot:actions>
            @can('create', App\Modules\QualityModule\Models\Evaluation::class)
                <flux:button href="{{ route('quality.evaluations.create') }}" variant="primary" icon="plus" wire:navigate>Nueva Evaluación</flux:button>
            @endcan
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Agente, evaluador o interacción..." class="!w-56" />
                <flux:select wire:model.live="scope" class="!w-36">
                    <option value="all">Todas</option>
                    <option value="mine">Mías</option>
                    <option value="unassigned">Sin asignar</option>
                </flux:select>
                <flux:select wire:model.live="queueFilter" placeholder="Cola" class="!w-44">
                    <option value="">Todas</option>
                    @foreach($queues as $queue)
                        <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="teamFilter" placeholder="Equipo" class="!w-40">
                    <option value="">Todos</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="evaluatorFilter" placeholder="Evaluador" class="!w-40">
                    <option value="">Todos</option>
                    @foreach($evaluators as $evaluator)
                        <option value="{{ $evaluator->id }}">{{ $evaluator->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="channelFilter" placeholder="Canal" class="!w-36">
                    <option value="">Todos</option>
                    @foreach($channels as $channel)
                        <option value="{{ $channel->id }}">{{ $channel->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="statusFilter" placeholder="Estado" class="!w-36">
                    <option value="">Todos</option>
                    @foreach(App\Modules\QualityModule\Enums\EvaluationStatus::cases() as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="classificationFilter" placeholder="Resultado" class="!w-36">
                    <option value="">Todos</option>
                    @foreach($classifications as $classification)
                        <option value="{{ $classification }}">{{ $classification }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="redFlagFilter" placeholder="Hallazgo" class="!w-36">
                    <option value="">Todos</option>
                    <option value="1">Con hallazgo</option>
                    <option value="0">Sin hallazgo</option>
                </flux:select>
                <flux:input type="date" wire:model.live="dateFrom" class="!w-36" />
                <flux:input type="date" wire:model.live="dateTo" class="!w-36" />
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    <x-wfm.table :headers="[
        ['label' => 'Interacción'],
        ['label' => 'Fecha', 'sortable' => true],
        ['label' => 'Agente'],
        ['label' => 'Cola'],
        ['label' => 'Evaluador'],
        ['label' => 'Score', 'sortable' => true],
        ['label' => 'Estado'],
        ['label' => 'Hallazgo'],
        ['label' => 'Acciones', 'align' => 'end'],
    ]" compact>
        @forelse($evaluations as $evaluation)
            <flux:table.row :key="$evaluation->id">
                <flux:table.cell class="text-xs font-mono">
                    {{ $evaluation->call_record_id ? '#'.$evaluation->call_record_id : '—' }}
                </flux:table.cell>
                <flux:table.cell class="text-sm cursor-pointer" wire:click="sortBy('dteval')">
                    {{ $evaluation->dteval?->format('d/m/Y') }}
                    @if($sortField === 'dteval')
                        <flux:icon :name="$sortDirection === 'asc' ? 'arrow-up' : 'arrow-down'" class="inline w-3 h-3 text-wfm-info" />
                    @endif
                </flux:table.cell>
                <flux:table.cell>
                    <div class="text-sm">{{ $evaluation->employee?->full_name ?? 'Desconocido' }}</div>
                    <div class="text-xs text-slate-400">{{ $evaluation->employee?->team?->name }}</div>
                </flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" color="zinc">{{ $evaluation->queue?->name }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $evaluation->evaluator?->name ?? '—' }}</flux:table.cell>
                <flux:table.cell>
                    @if($evaluation->score_final !== null || $evaluation->score !== null)
                        <x-wfm.adherence-badge :value="$evaluation->score_final ?? $evaluation->score" target="60" size="xs" />
                    @else
                        <span class="text-xs text-slate-400">—</span>
                    @endif
                </flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" color="{{ $evaluation->status === App\Modules\QualityModule\Enums\EvaluationStatus::Completed ? 'green' : ($evaluation->status === App\Modules\QualityModule\Enums\EvaluationStatus::InProgress ? 'sky' : 'zinc') }}">
                        {{ $evaluation->status->label() }}
                    </flux:badge>
                </flux:table.cell>
                <flux:table.cell>
                    @if($evaluation->has_redflag)
                        <flux:badge size="sm" color="red" icon="exclamation-triangle">Sí</flux:badge>
                    @else
                        <span class="text-xs text-slate-400">No</span>
                    @endif
                </flux:table.cell>
                <flux:table.cell class="text-right">
                    <flux:dropdown>
                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />
                        <flux:menu>
                            @if($evaluation->status === App\Modules\QualityModule\Enums\EvaluationStatus::Completed)
                                <flux:menu.item icon="eye" href="{{ route('quality.evaluations.result', $evaluation->id) }}" wire:navigate>Ver resultado</flux:menu.item>
                            @else
                                <flux:menu.item icon="play" href="{{ route('quality.evaluations.show', $evaluation->id) }}" wire:navigate>Continuar</flux:menu.item>
                            @endif
                            @if($evaluation->evaluation_purpose === App\Modules\QualityModule\Enums\EvaluationPurpose::Operational && $evaluation->call_record_id !== null && $evaluation->form_version_id !== null)
                                @can('create', App\Modules\QualityModule\Models\CalibrationSession::class)
                                    <flux:menu.item icon="scale" href="{{ route('quality.calibrations.create', ['evaluacion' => $evaluation->id]) }}" wire:navigate>Calibrar</flux:menu.item>
                                @endcan
                            @endif
                            @can('create', [App\Modules\QualityModule\Models\Feedback::class, $evaluation])
                                <flux:menu.item icon="chat-bubble-left-right" href="{{ route('quality.feedback.create', $evaluation->id) }}" wire:navigate>Dar feedback</flux:menu.item>
                            @endcan
                            @can('delete', $evaluation)
                                <flux:menu.item icon="trash" variant="danger" wire:click="voidEvaluation('{{ $evaluation->id }}')" wire:confirm="¿Anular esta evaluación? La interacción volverá a estar disponible si cumple elegibilidad.">Anular</flux:menu.item>
                            @endcan
                        </flux:menu>
                    </flux:dropdown>
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="9">
                    <x-wfm.empty icon="magnifying-glass" message="No se encontraron evaluaciones con los filtros aplicados." />
                </flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <div>{{ $evaluations->links() }}</div>
</div>
