<div class="space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <x-wfm.page-header
                :title="'Notificación #'.$log->id"
                :description="$log->type?->value ?? (string) $log->type"
            />
            <div class="mt-2 flex flex-wrap gap-2">
                <flux:badge size="sm" :color="match($log->severity) { 'critical' => 'red', 'warning' => 'amber', default => 'sky' }">Severidad: {{ ucfirst($log->severity) }}</flux:badge>
                <flux:badge size="sm" color="zinc">Log: {{ $log->status }}</flux:badge>
                <flux:badge size="sm" color="blue">Módulo: {{ $log->source_module }}</flux:badge>
            </div>
        </div>
        <flux:button :href="route('admin.notification-deliveries')" variant="ghost" icon="arrow-left" wire:navigate>Volver al historial</flux:button>
    </div>

    <x-wfm.section>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4 text-sm">
            <div><p class="text-[10px] uppercase text-wfm-surface-muted">Tipo</p><p class="font-medium">{{ $log->type?->value ?? $log->type }}</p></div>
            <div><p class="text-[10px] uppercase text-wfm-surface-muted">Evento</p><p class="font-medium">{{ $log->event_type }}</p></div>
            <div><p class="text-[10px] uppercase text-wfm-surface-muted">Event key</p><p class="font-mono text-xs break-all">{{ $log->event_key }}</p></div>
            <div><p class="text-[10px] uppercase text-wfm-surface-muted">Event ID</p><p class="font-mono text-xs break-all">{{ $log->event_id ?? '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-wfm-surface-muted">Creada</p><p>{{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-wfm-surface-muted">Ocurrida</p><p>{{ $log->occurred_at?->format('Y-m-d H:i:s') ?? '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-wfm-surface-muted">Destinatarios</p><p>{{ $log->recipients_count }}</p></div>
        </div>
    </x-wfm.section>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
        <x-wfm.kpi label="Destinatarios" :value="$log->recipients_count" />
        <x-wfm.kpi label="Entregas" :value="$summary['total']" />
        <x-wfm.kpi label="Pendientes" :value="$summary['pending']" />
        <x-wfm.kpi label="En proceso" :value="$summary['sending']" />
        <x-wfm.kpi label="Entregadas" :value="$summary['delivered']" color="success" />
        <x-wfm.kpi label="Fallidas" :value="$summary['failed']" color="danger" />
        <x-wfm.kpi label="Omitidas" :value="$summary['skipped']" />
        <x-wfm.kpi label="Canceladas" :value="$summary['cancelled']" />
    </div>
    <p class="text-[11px] text-wfm-surface-muted">Estados independientes: <code>pending</code> y <code>sending</code> se muestran por separado.</p>

    <x-wfm.section>
        <x-wfm.table :headers="['Destinatario', 'Canal', 'Estado', 'Intentos', 'Fechas', 'Diagnóstico']" compact>
            @forelse($deliveries as $delivery)
                @php
                    $statusLabels = ['pending' => 'Pendiente', 'sending' => 'En proceso', 'delivered' => 'Entregada', 'failed' => 'Fallida', 'skipped' => 'Omitida', 'cancelled' => 'Cancelada'];
                    $statusColors = ['pending' => 'amber', 'sending' => 'sky', 'delivered' => 'emerald', 'failed' => 'red', 'skipped' => 'zinc', 'cancelled' => 'zinc'];
                    $error = $delivery->last_error;
                    $knownDiagnostics = [
                        'no-linked-account' => 'Sin cuenta vinculada activa y verificada.',
                        'unknown-channel' => 'Canal no registrado.',
                        'channel-disabled' => 'Canal deshabilitado por política.',
                        'system-disabled' => 'Sistema de notificaciones deshabilitado por política.',
                        'webex-misconfigured: sin bot_token' => 'Configuración Webex incompleta (token).',
                        'webex-no-destination: cuenta sin identidad externa' => 'Cuenta sin identidad externa Webex.',
                    ];
                    $diagnosticLabel = null;
                    if (is_string($error) && $error !== '') {
                        $diagnosticLabel = $knownDiagnostics[$error] ?? null;
                        if ($diagnosticLabel === null) {
                            if (str_starts_with($error, 'unknown-channel:')) $diagnosticLabel = 'Canal no registrado.';
                            elseif (str_starts_with($error, 'webex-auth-')) $diagnosticLabel = 'Error de autenticación/autorización Webex.';
                            elseif (str_starts_with($error, 'webex-http-429')) $diagnosticLabel = 'Límite de tasa Webex (429).';
                            elseif (str_starts_with($error, 'webex-http-5')) $diagnosticLabel = 'Error temporal del proveedor Webex (5xx).';
                            elseif (str_starts_with($error, 'webex-http-4')) $diagnosticLabel = 'Error de solicitud Webex (4xx).';
                            elseif (str_starts_with($error, 'webex-connection:')) $diagnosticLabel = 'Error de conexión/timeout con Webex.';
                        }
                    }
                @endphp
                <flux:table.row :key="$delivery->id">
                    <flux:table.cell>
                        <div>
                            <p class="text-xs font-medium text-wfm-navy-800 dark:text-white">{{ $delivery->recipient?->user?->name ?? 'Usuario #'.$delivery->recipient?->user_id }}</p>
                            <p class="text-[10px] text-wfm-surface-muted">{{ $delivery->recipient?->user?->email ?? '—' }}</p>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" color="blue">{{ strtoupper($delivery->channel) }}</flux:badge></flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$statusColors[$delivery->status] ?? 'zinc'">{{ $statusLabels[$delivery->status] ?? $delivery->status }}</flux:badge></flux:table.cell>
                    <flux:table.cell class="text-xs">{{ $delivery->attempts }}</flux:table.cell>
                    <flux:table.cell>
                        <div class="text-[10px] text-wfm-surface-muted space-y-0.5">
                            <div>Creada: {{ $delivery->created_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
                            <div>Enviada: {{ $delivery->sent_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
                            <div>Entregada: {{ $delivery->delivered_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
                            <div>Fallida: {{ $delivery->failed_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
                            <div>Próximo reintento: {{ $delivery->next_retry_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if(in_array($delivery->status, ['failed', 'skipped'], true))
                            @if($diagnosticLabel)
                                <p class="text-xs text-wfm-navy-700 dark:text-zinc-200">{{ $diagnosticLabel }}</p>
                            @endif
                            @if(is_string($error) && $error !== '')
                                <p class="text-[10px] text-wfm-surface-muted font-mono break-all">{{ \Illuminate\Support\Str::limit($error, 180) }}</p>
                            @else
                                <p class="text-[10px] text-wfm-surface-muted">Sin diagnóstico adicional disponible.</p>
                            @endif
                        @elseif(is_string($error) && $error !== '')
                            <p class="text-[10px] text-wfm-surface-muted font-mono break-all">{{ \Illuminate\Support\Str::limit($error, 120) }}</p>
                        @else
                            <span class="text-[10px] text-wfm-surface-muted">—</span>
                        @endif
                        @if($delivery->external_message_id)
                            <p class="text-[10px] text-wfm-surface-muted font-mono break-all mt-1">Ext ID: {{ \Illuminate\Support\Str::limit($delivery->external_message_id, 80) }}</p>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6"><x-wfm.empty icon="inbox" message="No hay entregas registradas para esta notificación." /></flux:table.cell>
                </flux:table.row>
            @endforelse
        </x-wfm.table>

        <div class="mt-4">{{ $deliveries->links() }}</div>
    </x-wfm.section>
</div>
