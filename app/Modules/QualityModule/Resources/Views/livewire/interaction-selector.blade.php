<div class="space-y-6">
    <x-wfm.page-header title="Seleccionar Interacción" description="Elija una llamada cerrada, de una cola evaluable y con formulario publicado.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.evaluations.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
        </x-slot:actions>
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.250ms="search" placeholder="Agente, teléfono o llamada..." class="!w-56" />
                <flux:select wire:model.live="queueFilter" placeholder="Cola" class="!w-48">
                    <option value="">Todas</option>
                    @foreach($queues as $queue)
                        <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                    @endforeach
                </flux:select>
                <flux:input type="date" wire:model.live="dateFrom" class="!w-36" />
                <flux:input type="date" wire:model.live="dateTo" class="!w-36" />
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if($errorMessage)
        <flux:callout color="red" icon="exclamation-triangle">{{ $errorMessage }}</flux:callout>
    @endif

    <flux:card class="space-y-3">
        <flux:heading size="sm">Modo de origen</flux:heading>
        <div class="flex flex-wrap gap-2">
            <flux:button size="sm" variant="{{ $mode === 'acd' ? 'primary' : 'ghost' }}" wire:click="selectMode('acd')">Desde ACD</flux:button>
            <flux:button size="sm" variant="{{ $mode === 'clip_acd' ? 'primary' : 'ghost' }}" wire:click="selectMode('clip_acd')">Clip + ACD</flux:button>
            <flux:button size="sm" variant="{{ $mode === 'clip_manual' ? 'primary' : 'ghost' }}" wire:click="selectMode('clip_manual')">Clip manual</flux:button>
        </div>
        @if($mode !== 'acd')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <flux:input type="file" wire:model="clip" label="Clip OBS (mp4/webm/mov/mp3/wav, máx 200MB)" />
                <flux:select wire:model.live="manualQueueId" label="Cola CSQ_* evaluable *" placeholder="Seleccione cola">
                    @foreach($queues as $queue)
                        <option value="{{ $queue->id }}">{{ $queue->name }}</option>
                    @endforeach
                </flux:select>
                @if($mode === 'clip_manual')
                    <flux:input type="number" wire:model="manualAgentId" label="ID agente (employees) *" />
                    <flux:input type="datetime-local" wire:model="manualCallStartedAt" label="Fecha/hora llamada *" />
                @else
                    <flux:input type="number" wire:model="manualCallRecordId" label="ID call_record ACD *" />
                @endif
                <flux:select wire:model="clipClassification" label="Clasificación *">
                    <option value="internal">Interno</option>
                    <option value="confidential">Confidencial</option>
                    <option value="pii">PII</option>
                </flux:select>
                <flux:input type="date" wire:model="clipRetentionUntil" label="Retener hasta" />
                <flux:input wire:model="clipConsentReference" label="Referencia de consentimiento" />
            </div>
            <div class="flex justify-end">
                <flux:button wire:click="startManualClip" variant="primary" icon="arrow-up-tray" wire:loading.attr="disabled">Subir clip e iniciar evaluación</flux:button>
            </div>
        @endif
    </flux:card>

    @if($statusMessage)
        <flux:callout color="blue" icon="information-circle">{{ $statusMessage }}</flux:callout>
    @endif

    @if($resolution !== null)
        <flux:card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <flux:heading size="sm">Estrategia de muestreo</flux:heading>
                    @if($resolution->isContradictory)
                        <flux:badge color="red">Configuración contradictoria</flux:badge>
                    @elseif($resolution->strategy !== null)
                        <flux:badge color="{{ $resolution->isSupported ? 'blue' : 'amber' }}">
                            {{ $resolution->strategy->label() }}{{ $resolution->isSupported ? '' : ' (No disponible)' }}
                        </flux:badge>
                    @else
                        <flux:badge color="zinc">Sin configuración</flux:badge>
                    @endif
                    @if($compliance !== null)
                        <flux:badge color="sky">{{ $compliance['sampling_mode_label'] ?? 'ACD' }}</flux:badge>
                        @if($compliance['is_declared'] ?? false)
                            <flux:badge color="amber">Declarado</flux:badge>
                        @endif
                    @endif
                </div>

                @if($resolution->isSupported && $resolution->strategy?->value === 'random')
                    <div class="flex items-center gap-2">
                        <flux:input
                            type="number"
                            min="1"
                            wire:model="randomCount"
                            placeholder="Pendientes ({{ $compliance['pending_to_start'] ?? 0 }})"
                            class="!w-36"
                        />
                        <flux:button
                            wire:click="executeRandom"
                            wire:loading.attr="disabled"
                            wire:target="executeRandom"
                            variant="primary"
                            icon="sparkles"
                        >
                            Ejecutar muestreo aleatorio
                        </flux:button>
                    </div>
                @endif
            </div>

            @if($resolution->isContradictory)
                <flux:callout color="red" icon="exclamation-triangle">
                    La configuración de muestreo de esta cola presenta estrategias contradictorias entre la configuración de cola y la meta activa. Resuelva el conflicto antes de iniciar evaluaciones.
                </flux:callout>
            @elseif(! $resolution->isValid)
                <flux:callout color="amber" icon="exclamation-triangle">
                    La cola no cuenta con una configuración de calidad activa y vigente para ejecutar muestreo.
                </flux:callout>
            @elseif(! $resolution->isSupported)
                <flux:callout color="amber" icon="exclamation-triangle">
                    La estrategia <strong>{{ $resolution->strategy?->label() }}</strong> aún no está disponible para ejecución. Utilice una cola con estrategia Manual o Aleatorio.
                </flux:callout>
            @endif

            @if($compliance !== null)
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                    <x-wfm.kpi label="Meta del período" :value="$compliance['target']" />
                    <x-wfm.kpi label="Completadas" :value="$compliance['completed']" color="success" />
                    <x-wfm.kpi label="En progreso" :value="$compliance['in_progress']" color="info" />
                    <x-wfm.kpi label="Pendientes por iniciar" :value="$compliance['pending_to_start']" color="warning" />
                    <x-wfm.kpi label="Disponibles" :value="$compliance['available']" />
                </div>
            @endif
        </flux:card>
    @endif

    @if($myActiveEvaluations->isNotEmpty())
        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:heading size="sm">Tus evaluaciones en progreso</flux:heading>
                <flux:badge size="sm" color="sky">{{ $myActiveEvaluations->count() }} activas</flux:badge>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach($myActiveEvaluations as $activeEval)
                    <div class="flex items-center justify-between gap-2 rounded-md border border-slate-200 px-3 py-2 text-xs">
                        <div>
                            <div class="font-medium text-slate-800">{{ $activeEval->employee?->full_name ?? 'Agente' }}</div>
                            <div class="text-slate-500">
                                {{ $activeEval->queue?->name ?? '—' }} · {{ $activeEval->call_record_id ? '#'.$activeEval->call_record_id : 'Manual' }}
                            </div>
                        </div>
                        <flux:button href="{{ route('quality.evaluations.show', $activeEval->id) }}" size="xs" variant="ghost" icon="play" wire:navigate>
                            Continuar
                        </flux:button>
                    </div>
                @endforeach
            </div>
        </flux:card>
    @endif

    @php
        $manualBlocked = $resolution !== null && (! $resolution->isSupported || $resolution->strategy?->value !== 'manual');
    @endphp

    <x-wfm.table :headers="[
        ['label' => 'Interacción'],
        ['label' => 'Fecha'],
        ['label' => 'Agente'],
        ['label' => 'Cola'],
        ['label' => 'Canal'],
        ['label' => 'Duración'],
        ['label' => 'Formulario'],
        ['label' => 'Acciones', 'numeric' => true],
    ]" compact>
        @forelse($calls as $call)
            <flux:table.row :key="$call->id">
                <flux:table.cell class="text-sm font-mono">#{{ $call->id }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->ivr_started_at?->format('d/m/Y H:i') }}</flux:table.cell>
                <flux:table.cell>
                    <div class="text-sm">{{ $call->employee?->full_name }}</div>
                    <div class="text-xs text-slate-400">{{ $call->employee?->employee_number }}</div>
                </flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->queue?->name }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->queue?->channel?->name ?? '—' }}</flux:table.cell>
                <flux:table.cell class="text-sm">{{ $call->duration_minutes !== null ? number_format($call->duration_minutes, 1).' min' : '—' }}</flux:table.cell>
                <flux:table.cell>
                    <flux:badge size="sm" color="zinc">{{ $call->quality_form_name ?? '—' }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="text-right">
                    @if(! $manualBlocked)
                        <flux:button
                            wire:click="start({{ $call->id }})"
                            wire:loading.attr="disabled"
                            wire:target="start"
                            size="sm"
                            variant="primary"
                            icon="play"
                        >
                            Evaluar
                        </flux:button>
                    @else
                        <flux:badge size="sm" color="zinc">No manual</flux:badge>
                    @endif
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row>
                <flux:table.cell colspan="8">
                    <x-wfm.empty icon="phone" message="No hay interacciones elegibles. Verifique que la cola tenga formulario publicado y que la llamada esté cerrada." />
                </flux:table.cell>
            </flux:table.row>
        @endforelse
    </x-wfm.table>

    <div>{{ $calls->links() }}</div>
</div>
