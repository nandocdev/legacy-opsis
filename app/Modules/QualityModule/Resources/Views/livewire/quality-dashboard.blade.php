<div class="space-y-6">
    <x-wfm.page-header title="Panel de Calidad" description="Estado operativo, pendientes y prioridades del ciclo de evaluación ({{ $data['from'] }} — {{ $data['to'] }}).">
        <x-slot:actions>
            <flux:button href="{{ route('quality.intelligence') }}" variant="ghost" icon="sparkles" wire:navigate>Inteligencia</flux:button>
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input type="date" wire:model.live="dateFrom" class="!w-36" />
                <flux:input type="date" wire:model.live="dateTo" class="!w-36" />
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
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    <div class="grid grid-cols-2 lg:grid-cols-5 xl:grid-cols-10 gap-3">
        <x-wfm.kpi label="Calidad promedio" :value="($data['average'] ?: '—').($data['average'] ? '%' : '')" color="info" />
        <x-wfm.kpi label="Planificadas" :value="$data['planned']" />
        <x-wfm.kpi label="Completadas" :value="$data['completed']" color="success" />
        <x-wfm.kpi label="En progreso" :value="$data['in_progress']" color="info" />
        <x-wfm.kpi label="Por iniciar" :value="$data['pending_to_start']" color="warning" />
        <x-wfm.kpi label="Disponibles" :value="$data['available']" />
        <x-wfm.kpi label="Sobrecumplimiento" :value="$data['overcompliance']" />
        <x-wfm.kpi label="Cumplimiento" :value="$data['compliance'] !== null ? $data['compliance'].'%' : '—'" />
        <x-wfm.kpi label="Con hallazgo" :value="$data['with_red_flags']" color="danger" />
        <x-wfm.kpi label="Vencidas" :value="$data['overdue_count']" color="danger" />
    </div>

    @if($data['alerts'] !== [])
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @foreach($data['alerts'] as $alert)
                <flux:callout color="{{ $alert['level'] }}" icon="exclamation-triangle">
                    <strong>{{ $alert['value'] }}</strong> {{ $alert['label'] }}
                </flux:callout>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-wfm.section title="Tendencia de calidad">
            @if($data['trend']->isEmpty())
                <x-wfm.empty icon="chart-bar" message="Sin evaluaciones en el período." />
            @else
                <x-apex-chart id="quality-trend-chart" :options="$trendOptions" height="260px" label="Tendencia de score promedio" />
            @endif
        </x-wfm.section>

        <x-wfm.section title="Distribución por cola">
            @if($data['queue_distribution']->isEmpty())
                <x-wfm.empty icon="queue-list" message="Sin evaluaciones por cola." />
            @else
                <x-apex-chart id="quality-queue-chart" :options="$queueOptions" height="260px" label="Evaluaciones por cola" />
            @endif
        </x-wfm.section>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-wfm.section title="Criterios con mayor incumplimiento">
            <x-wfm.table :headers="[['label' => 'Criterio'], ['label' => 'Incumplimientos', 'numeric' => true]]" compact>
                @forelse($data['top_failed_criteria'] as $criterion)
                    <flux:table.row :key="$criterion->criterio_text">
                        <flux:table.cell class="text-xs">{{ $criterion->criterio_text }}</flux:table.cell>
                        <flux:table.cell class="text-right text-sm font-semibold tabular-nums">{{ $criterion->total }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="2">
                            <x-wfm.empty icon="check-circle" message="Sin incumplimientos registrados." />
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
        </x-wfm.section>

        <x-wfm.section title="Distribución por equipo">
            <x-wfm.table :headers="[['label' => 'Equipo'], ['label' => 'Evaluaciones', 'numeric' => true], ['label' => 'Promedio', 'numeric' => true]]" compact>
                @forelse($data['team_distribution'] as $team)
                    <flux:table.row :key="$team['label']">
                        <flux:table.cell class="text-xs">{{ $team['label'] }}</flux:table.cell>
                        <flux:table.cell class="text-right tabular-nums">{{ $team['total'] }}</flux:table.cell>
                        <flux:table.cell class="text-right tabular-nums">{{ $team['average'] }}%</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3">
                            <x-wfm.empty icon="user-group" message="Sin evaluaciones por equipo." />
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
        </x-wfm.section>
    </div>
</div>
