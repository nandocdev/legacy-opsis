<div class="space-y-6">
    <x-wfm.page-header title="Notificaciones" description="Buzón personal de avisos del sistema, de lo más reciente a lo más antiguo.">
        <x-slot:actions>
            <flux:button wire:click="markAllAsRead" variant="primary" size="sm" icon="check"
                :disabled="$this->unreadCount === 0" wire:loading.attr="disabled">
                Marcar todo como leído
            </flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-wfm.kpi :value="$stats['total']" label="Total recibidas" icon="bell" color="default" />
        <x-wfm.kpi :value="$stats['unread']" label="Sin leer" icon="envelope" color="info" />
        <x-wfm.kpi :value="$stats['critical_unread']" label="Críticas sin leer" icon="exclamation-circle" color="danger" />
    </div>

    {{-- Buzón: lista ~1/3 · lectura ~2/3 en desktop; apilado en móvil --}}
    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(320px,400px)_minmax(0,1fr)]">
        {{-- Columna izquierda: lista --}}
        <x-wfm.section title="Bandeja" description="Selecciona un aviso para leerlo.">
            <x-slot:actions>
                @if($stats['total'] > $stats['unread'] && $stats['total'] > 0)
                    <flux:button wire:click="deleteRead" wire:confirm="¿Eliminar todas las notificaciones ya leídas?" variant="ghost" size="sm" icon="trash">
                        Limpiar leídas
                    </flux:button>
                @endif
            </x-slot:actions>

            <x-wfm.filter-bar label="Filtrar por" :clear="$search !== '' || $status !== 'all' || $level !== 'all'" clearWire="clearFilters">
                <div class="relative min-w-0 flex-1 basis-full">
                    <flux:icon.magnifying-glass class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por título, mensaje o tipo..."
                        aria-label="Buscar notificaciones" class="input-wfm pl-8" />
                </div>

                <flux:select wire:model.live="status" aria-label="Filtrar por estado de lectura" class="w-full flex-1">
                    <flux:select.option value="all">Todas</flux:select.option>
                    <flux:select.option value="unread">No leídas</flux:select.option>
                    <flux:select.option value="read">Leídas</flux:select.option>
                </flux:select>

                <flux:select wire:model.live="level" aria-label="Filtrar por nivel" class="w-full flex-1">
                    <flux:select.option value="all">Todos los niveles</flux:select.option>
                    <flux:select.option value="info">Informativas</flux:select.option>
                    <flux:select.option value="success">Éxito</flux:select.option>
                    <flux:select.option value="warning">Advertencias</flux:select.option>
                    <flux:select.option value="critical">Críticas</flux:select.option>
                </flux:select>
            </x-wfm.filter-bar>

            <div wire:loading.flex wire:target="search, status, level, clearFilters, gotoPage, nextPage, previousPage" class="items-center justify-center gap-2 py-6 text-xs text-slate-500" role="status" aria-live="polite">
                <flux:icon.arrow-path class="h-4 w-4 motion-safe:animate-spin" aria-hidden="true" />
                Cargando notificaciones…
            </div>

            <div class="mt-3 overflow-y-auto rounded-md border border-wfm-hairline bg-white lg:max-h-[640px]" wire:key="notification-list" role="listbox" aria-label="Lista de notificaciones">
                @forelse($notifications as $notification)
                    @php
                        $data = $notification->data ?? [];
                        $lvl = $data['level'] ?? 'info';
                        $dot = match($lvl) {
                            'success' => 'bg-wfm-available',
                            'warning' => 'bg-wfm-break',
                            'critical' => 'bg-wfm-exception',
                            default => 'bg-wfm-active',
                        };
                        $isUnread = is_null($notification->read_at);
                        $isSelected = $selected && $selected->id === $notification->id;
                    @endphp
                    <button type="button" wire:key="notif-{{ $notification->id }}" wire:click="selectNotification('{{ $notification->id }}')"
                        role="option" aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                        aria-label="{{ $data['title'] ?? 'Notificación' }}{{ $isUnread ? ', sin leer' : '' }}"
                        class="flex w-full items-start gap-2.5 border-b border-wfm-hairline px-3 py-2.5 text-left transition-colors last:border-b-0 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-sky-600 {{ $isSelected ? 'bg-sky-50/70' : '' }}"
                        @if($isSelected) style="box-shadow: inset 2px 0 0 #0284c7" @endif>
                        <span class="mt-1.5 h-2 w-2 flex-shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="type-headline-md min-w-0 flex-1 truncate text-slate-900">{{ $data['title'] ?? 'Notificación' }}</span>
                                @if($isUnread)
                                    <span class="type-label-caps flex-shrink-0 text-sky-700">Sin leer</span>
                                @endif
                            </span>
                            @if(!empty($data['message']))
                                <span class="mt-0.5 line-clamp-2 block text-xs leading-5 text-slate-600">{{ $data['message'] }}</span>
                            @endif
                            <span class="mt-1 block text-[11px] tabular-data text-slate-500">
                                {{ $notification->created_at?->diffForHumans() }}
                            </span>
                        </span>
                    </button>
                @empty
                    <x-wfm.empty icon="bell" message="Sin notificaciones"
                        description="No hay avisos para los filtros actuales. Ajusta la búsqueda o limpia los filtros." />
                @endforelse
            </div>

            @if($notifications->hasPages())
                <div class="mt-3 flex items-center justify-between gap-2 border-t border-wfm-hairline bg-wfm-canvas px-3 py-2">
                    @if($notifications->onFirstPage())
                        <span class="inline-flex min-h-[28px] cursor-not-allowed items-center gap-1 rounded-[4px] border border-wfm-hairline px-2.5 text-xs text-slate-400" aria-disabled="true">‹ Anterior</span>
                    @else
                        <button type="button" wire:click="previousPage" wire:loading.attr="disabled"
                            class="inline-flex min-h-[28px] items-center gap-1 rounded-[4px] border border-wfm-strong bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-sky-600">‹ Anterior</button>
                    @endif
                    @if($notifications->hasMorePages())
                        <button type="button" wire:click="nextPage" wire:loading.attr="disabled"
                            class="inline-flex min-h-[28px] items-center gap-1 rounded-[4px] border border-wfm-strong bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-sky-600">Siguiente ›</button>
                    @else
                        <span class="inline-flex min-h-[28px] cursor-not-allowed items-center gap-1 rounded-[4px] border border-wfm-hairline px-2.5 text-xs text-slate-400" aria-disabled="true">Siguiente ›</span>
                    @endif
                </div>
            @endif
        </x-wfm.section>

        {{-- Columna derecha: panel de lectura --}}
        <x-wfm.section title="Lectura" description="Detalle del aviso seleccionado.">
            @if($selected)
                @php
                    $sdata = $selected->data ?? [];
                    $slevel = $sdata['level'] ?? 'info';
                    $sMeta = [
                        'info' => ['class' => 'badge-wfm-activo', 'label' => 'Informativa', 'icon' => 'information-circle'],
                        'success' => ['class' => 'badge-wfm-adherente', 'label' => 'Éxito', 'icon' => 'check-circle'],
                        'warning' => ['class' => 'badge-wfm-pausa', 'label' => 'Advertencia', 'icon' => 'exclamation-triangle'],
                        'critical' => ['class' => 'badge-wfm-critical', 'label' => 'Crítica', 'icon' => 'exclamation-circle'],
                    ][$slevel] ?? ['class' => 'badge-wfm-desconectado', 'label' => ucfirst($slevel), 'icon' => 'bell'];
                    $sUnread = is_null($selected->read_at);
                    $sType = class_basename($selected->type);
                @endphp
                <div wire:key="reading-{{ $selected->id }}" aria-live="polite" @if($slevel === 'critical' && $sUnread) role="alert" @endif>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="{{ $sMeta['class'] }}">
                            <flux:icon :name="$sMeta['icon']" class="h-3 w-3" aria-hidden="true" />
                            <span>{{ $sMeta['label'] }}</span>
                        </span>
                        @if($sUnread)
                            <span class="type-label-caps text-sky-700">Sin leer</span>
                            {{-- Auto-marcar como leída a los 3s de visible. Al cambiar de aviso el
                                nuevo panel limpia el temporizador pendiente del anterior. --}}
                            <span x-data x-init="clearTimeout(window.__notifReadTimer); window.__notifReadTimer = setTimeout(() => $wire.markAsRead('{{ $selected->id }}'), 3000)"
                                class="type-label-caps text-slate-400">· se marcará leída en 3 s</span>
                        @else
                            <span class="type-label-caps text-slate-500">Leída{{ $selected->read_at ? ' · '.$selected->read_at->diffForHumans() : '' }}</span>
                        @endif
                        <span class="ml-auto flex items-center gap-1">
                            @if($sUnread)
                                <flux:button wire:click="markAsRead('{{ $selected->id }}')" variant="ghost" size="sm" icon="check" wire:loading.attr="disabled">
                                    Marcar leída
                                </flux:button>
                            @endif
                            <flux:button wire:click="deleteNotification('{{ $selected->id }}')" wire:confirm="¿Eliminar esta notificación?"
                                variant="ghost" size="sm" icon="trash" class="text-slate-400 hover:text-rose-600" wire:loading.attr="disabled"
                                aria-label="Eliminar notificación seleccionada" />
                        </span>
                    </div>

                    <h2 class="type-headline-lg mt-2 text-slate-900">{{ $sdata['title'] ?? 'Notificación' }}</h2>                    <p class="mt-1 text-[11px] tabular-data text-slate-500">
                        <time datetime="{{ $selected->created_at?->toIso8601String() }}">{{ $selected->created_at?->format('d/m/Y H:i') }} ({{ $selected->created_at?->diffForHumans() }})</time>
                        <span aria-hidden="true"> · </span>
                        <span class="font-mono">{{ $sType }}</span>
                        @if(!empty($sdata['resourceType']) || !empty($sdata['resourceId']))
                            <span aria-hidden="true"> · </span>
                            <span class="font-mono">{{ $sdata['resourceType'] ?? '' }}{{ !empty($sdata['resourceId']) ? ' #'.$sdata['resourceId'] : '' }}</span>
                        @endif
                    </p>

                    @if(!empty($sdata['message']))
                        <p class="mt-3 text-sm leading-6 text-slate-700">{{ $sdata['message'] }}</p>
                    @endif

                    @if(!empty($sdata['summary']))
                        <p class="mt-2 text-sm font-medium text-slate-800">{{ $sdata['summary'] }}</p>
                    @endif

                    @if(!empty($sdata['facts']) && is_array($sdata['facts']))
                        <dl class="mt-4 divide-y divide-wfm-hairline rounded-md border border-wfm-hairline bg-slate-50/50">
                            @foreach($sdata['facts'] as $fact)
                                @if(is_array($fact) && isset($fact['label'], $fact['value']))
                                    <div class="flex items-start justify-between gap-3 px-3 py-2">
                                        <dt class="text-xs text-slate-500">{{ $fact['label'] }}</dt>
                                        <dd class="text-right text-xs font-semibold tabular-data text-slate-900">{{ $fact['value'] }}</dd>
                                    </div>
                                @endif
                            @endforeach
                        </dl>
                    @endif

                    @if(!empty($sdata['recommendation']))
                        <p class="mt-3 rounded-md border border-sky-200 bg-sky-50/60 px-3 py-2 text-xs leading-5 text-sky-900">{{ $sdata['recommendation'] }}</p>
                    @endif

                    @if(isset($sdata['action_url']) && $sdata['action_url'] && $sdata['action_url'] !== '#')
                        <div class="mt-4 flex flex-wrap gap-2">
                            <flux:button href="{{ $sdata['action_url'] }}" wire:navigate variant="primary" size="sm" icon="arrow-top-right-on-square">
                                Ver detalle
                            </flux:button>
                        </div>
                    @endif
                </div>
            @else
                <x-wfm.empty icon="envelope-open" message="Nada seleccionado"
                    description="Elige un aviso de la bandeja para leer su detalle aquí." />
            @endif
        </x-wfm.section>
    </div>
</div>
