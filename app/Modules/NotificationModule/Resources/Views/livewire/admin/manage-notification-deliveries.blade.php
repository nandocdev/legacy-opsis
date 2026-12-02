<div class="space-y-6">
    <x-wfm.page-header
        title="Historial de entregas"
        description="Supervisión administrativa de notificaciones y entregas del NotificationModule."
    />

    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <x-wfm.kpi label="Notificaciones" :value="$indicators['notifications']" />
        <x-wfm.kpi label="Entregas (total)" :value="$indicators['deliveries']" />
        <x-wfm.kpi label="Pendientes" :value="$indicators['pending']" />
        <x-wfm.kpi label="Entregadas" :value="$indicators['delivered']" color="success" />
        <x-wfm.kpi label="Fallidas" :value="$indicators['failed']" color="danger" />
        <x-wfm.kpi label="Omitidas" :value="$indicators['skipped']" />
    </div>
    <p class="text-[11px] text-wfm-surface-muted">Indicadores calculados sobre el conjunto filtrado. “Notificaciones” y “Entregas” usan denominadores distintos.</p>

    <x-wfm.section>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4 mb-4">
            <flux:input type="date" wire:model.live="from" label="Desde" />
            <flux:input type="date" wire:model.live="to" label="Hasta" />
            <flux:select wire:model.live="type" label="Tipo">
                <flux:select.option value="">Todos los tipos</flux:select.option>
                @foreach($typeOptions as $t)
                    <flux:select.option value="{{ $t->value }}">{{ $t->value }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model.live.debounce.300ms="recipient" label="Destinatario" placeholder="Nombre o email" />
            <flux:select wire:model.live="channel" label="Canal">
                @foreach($channelOptions as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="deliveryStatus" label="Estado entrega">
                @foreach($statusOptions as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="severity" label="Severidad">
                @foreach($severityOptions as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <x-wfm.table :headers="['ID', 'Notificación', 'Evento / Origen', 'Severidad', 'Destinatarios', 'Entregas', 'Registro', '']" compact>
            @forelse($logs as $log)
                @php
                    $deliveries = $log->recipients->flatMap->deliveries;
                    $summary = $deliveries->groupBy('status')->map->count();
                    $channels = $deliveries->pluck('channel')->unique()->values();
                    $statusLabels = ['pending' => 'Pendiente', 'sending' => 'Pendiente', 'delivered' => 'Entregada', 'failed' => 'Fallida', 'skipped' => 'Omitida', 'cancelled' => 'Cancelada'];
                    $statusColors = ['pending' => 'amber', 'sending' => 'amber', 'delivered' => 'emerald', 'failed' => 'red', 'skipped' => 'zinc', 'cancelled' => 'zinc'];
                @endphp
                <flux:table.row :key="$log->id">
                    <flux:table.cell class="text-xs font-mono text-wfm-surface-muted">#{{ $log->id }}</flux:table.cell>
                    <flux:table.cell>
                        <div>
                            <p class="text-xs font-medium text-wfm-navy-800 dark:text-white">{{ $log->type?->value ?? $log->type }}</p>
                            <p class="text-[10px] text-wfm-surface-muted">Log: {{ $log->status }}</p>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>
                        <div>
                            <p class="text-xs text-wfm-navy-700 dark:text-zinc-200">{{ $log->event_type }}</p>
                            <p class="text-[10px] text-wfm-surface-muted">{{ $log->source_module }}</p>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="match($log->severity) { 'critical' => 'red', 'warning' => 'amber', default => 'sky' }">{{ ucfirst($log->severity) }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell>
                        <div class="text-xs">{{ $log->recipients_count }}</div>
                        <div class="text-[10px] text-wfm-surface-muted max-w-[180px] truncate">
                            {{ $log->recipients->take(2)->map(fn($r) => $r->user?->name ?? $r->user?->email ?? '#'.$r->user_id)->join(', ') }}
                            @if($log->recipients_count > 2)+{{ $log->recipients_count - 2 }}@endif
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>
                        <div class="space-y-1">
                            <div class="flex flex-wrap gap-1">
                                @foreach($channels as $ch)
                                    <flux:badge size="sm" color="blue">{{ strtoupper($ch) }}</flux:badge>
                                @endforeach
                            </div>
                            <div class="flex flex-wrap gap-1">
                                @foreach($summary as $status => $count)
                                    <flux:badge size="sm" :color="$statusColors[$status] ?? 'zinc'">{{ $statusLabels[$status] ?? $status }}: {{ $count }}</flux:badge>
                                @endforeach
                            </div>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell class="text-[10px] text-wfm-surface-muted">{{ $log->created_at?->format('Y-m-d H:i:s') }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:button size="sm" variant="ghost" icon="eye" :href="route('admin.notification-deliveries.show', $log->id)" wire:navigate>Ver</flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="8"><x-wfm.empty icon="inbox" message="No hay notificaciones para los filtros seleccionados." /></flux:table.cell>
                </flux:table.row>
            @endforelse
        </x-wfm.table>

        <div class="mt-4">{{ $logs->links() }}</div>
    </x-wfm.section>
</div>
