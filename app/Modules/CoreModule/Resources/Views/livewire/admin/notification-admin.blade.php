<div class="space-y-6">
    <div class="flex items-start justify-between gap-4">
        <x-wfm.page-header title="Administración de Notificaciones" description="Catálogo de tipos y configuración legacy de canales internos." />
        <div class="flex gap-2">
            <flux:button :href="route('admin.notification-channel-accounts')" variant="ghost" icon="link" wire:navigate>Vinculaciones</flux:button>
            <flux:button :href="route('admin.notification-deliveries')" variant="ghost" icon="inbox" wire:navigate>Historial entregas</flux:button>
        </div>
    </div>

    <flux:callout icon="information-circle" variant="secondary">
        <flux:callout.heading>Alcance de esta configuración</flux:callout.heading>
        <flux:callout.text>
            Esta pantalla administra el catálogo de tipos y la configuración <strong>legacy</strong> usada por <code>NotificationConfigService</code> (canales internos como base de datos, broadcast y correo).
            El canal <strong>Webex de NotificationModule</strong> se gobierna por <code>config/notifications.php</code> y <code>NotificationActivationPolicy</code>; los cambios aquí no habilitan ni deshabilitan deliveries Webex del NM.
        </flux:callout.text>
    </flux:callout>

    <x-wfm.section>
        <x-wfm.table :headers="['Evento', 'Categoría', 'Canales legacy', 'Estado legacy', '']" compact>
            @forelse($configs as $config)
                <flux:table.row :key="$config['event_type']">
                    @if($editingEventType === $config['event_type'])
                        <flux:table.cell colspan="5" class="p-0">
                            <div class="p-4 bg-wfm-surface rounded border border-wfm-info/20">
                                <div class="flex items-center justify-between mb-3">
                                    <div>
                                        <p class="text-sm font-semibold text-wfm-navy-800 dark:text-white">{{ $config['label'] }}</p>
                                        <p class="text-xs text-wfm-surface-muted">{{ $config['description'] }}</p>
                                        <p class="text-[10px] text-wfm-surface-muted font-mono mt-1">{{ $config['event_type'] }}</p>
                                    </div>
                                    <div class="flex gap-1">
                                        <flux:badge size="sm" color="zinc">{{ $config['category'] }}</flux:badge>
                                        <flux:badge size="sm" :color="match($config['suggested_severity']) { 'critical' => 'red', 'warning' => 'amber', default => 'sky' }">{{ ucfirst($config['suggested_severity']) }}</flux:badge>
                                        @if($config['mandatory'])
                                            <flux:badge size="sm" color="violet">Obligatoria</flux:badge>
                                        @endif
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <flux:field>
                                        <flux:label>Habilitado (legacy)</flux:label>
                                        <flux:switch wire:model="editIsEnabled" :disabled="$config['mandatory']" />
                                        @if($config['mandatory'])
                                            <flux:description>Este tipo es obligatorio: no puede deshabilitarse en la configuración legacy.</flux:description>
                                        @endif
                                    </flux:field>

                                    <flux:field>
                                        <flux:label>Canales legacy de notificación</flux:label>
                                        <flux:description>Aplica a <code>NotificationConfigService</code>/BaseNotification. No controla Webex de NotificationModule.</flux:description>
                                        <div class="flex flex-wrap gap-4 mt-1">
                                            @foreach($channelOptions as $channel => $channelLabel)
                                                <label class="flex items-center gap-2 text-xs cursor-pointer">
                                                    <flux:checkbox wire:model="editChannels" value="{{ $channel }}" />
                                                    {{ $channelLabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </flux:field>

                                    <div class="flex justify-end gap-2 pt-2 border-t border-wfm-surface-border">
                                        <flux:button wire:click="cancelEdit" variant="ghost">Cancelar</flux:button>
                                        <flux:button wire:click="save" variant="primary">Guardar</flux:button>
                                    </div>
                                </div>
                            </div>
                        </flux:table.cell>
                    @else
                        <flux:table.cell>
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="text-xs font-medium text-wfm-navy-800 dark:text-white">{{ $config['label'] }}</p>
                                    @if($config['mandatory'])
                                        <flux:badge size="sm" color="violet">Obligatoria</flux:badge>
                                    @endif
                                </div>
                                <p class="text-[10px] text-wfm-surface-muted font-mono">{{ $config['event_type'] }}</p>
                                <p class="text-[10px] text-wfm-surface-muted truncate max-w-xs">{{ $config['description'] }}</p>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex flex-col gap-1">
                                <span class="text-xs text-wfm-navy-700 dark:text-zinc-200">{{ $config['category'] }}</span>
                                <flux:badge size="sm" :color="match($config['suggested_severity']) { 'critical' => 'red', 'warning' => 'amber', default => 'sky' }">{{ ucfirst($config['suggested_severity']) }}</flux:badge>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex flex-wrap gap-1">
                                @foreach($config['channels'] as $ch)
                                    <flux:badge size="sm" :color="match($ch) {
                                        'database' => 'slate',
                                        'broadcast' => 'blue',
                                        'webex' => 'green',
                                        'mail' => 'orange',
                                        default => 'slate',
                                    }">{{ $channelOptions[$ch] ?? $ch }}</flux:badge>
                                @endforeach
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge :size="'sm'" :color="$config['is_enabled'] ? 'emerald' : 'red'">
                                {{ $config['is_enabled'] ? 'Activo' : 'Inactivo' }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:button wire:click="startEdit('{{ $config['event_type'] }}')" variant="ghost" size="sm" icon="pencil-square" />
                        </flux:table.cell>
                    @endif
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5">
                        <x-wfm.empty icon="bell" message="No hay configuraciones de notificación disponibles." />
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </x-wfm.table>
    </x-wfm.section>
</div>
