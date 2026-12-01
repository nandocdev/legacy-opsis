@use('App\Modules\InventoryModule\Enums\AssetAuditScope')
@use('App\Modules\InventoryModule\Enums\AssetAuditStatus')
@use('App\Modules\InventoryModule\Models\AssetAudit')

<div class="space-y-6">
    <x-wfm.page-header title="Auditorías físicas" description="Ciclo de conteo y verificación física del patrimonio institucional.">
        <x-slot:actions>
            @can('create', AssetAudit::class)
                <flux:button wire:click="openCreateModal" variant="primary" size="sm" icon="plus">
                    Crear auditoría
                </flux:button>
            @endcan
        </x-slot:actions>
    </x-wfm.page-header>

    <x-wfm.section title="Listado" description="Filtra por contenido, estado o alcance. El color acompaña al texto, nunca lo sustituye.">
        <x-wfm.filter-bar label="Filtrar por" :clear="$search !== '' || $status !== '' || $scope !== ''" clearWire="clearFilters">
            <div class="relative min-w-0 flex-1 basis-48">
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Número o nombre de auditoría…"
                    aria-label="Buscar auditorías" class="input-wfm pl-8" />
            </div>

            <flux:select wire:model.live="status" aria-label="Filtrar por estado" class="w-full sm:w-44">
                <flux:select.option value="">Todos los estados</flux:select.option>
                @foreach(AssetAuditStatus::cases() as $s)
                    <flux:select.option value="{{ $s->value }}">{{ $s->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="scope" aria-label="Filtrar por alcance" class="w-full sm:w-48">
                <flux:select.option value="">Todos los alcances</flux:select.option>
                @foreach(AssetAuditScope::cases() as $sc)
                    <flux:select.option value="{{ $sc->value }}">{{ $sc->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </x-wfm.filter-bar>

        <div wire:loading.flex wire:target="search, status, scope, clearFilters, gotoPage, nextPage, previousPage" class="items-center justify-center gap-2 py-6 text-xs text-slate-500" role="status" aria-live="polite">
            <flux:icon.arrow-path class="h-4 w-4 motion-safe:animate-spin" aria-hidden="true" />
            Cargando auditorías…
        </div>

        <div class="mt-3">
            <x-wfm.table :headers="['Número', 'Nombre', 'Alcance', 'Responsable', 'Programada', 'Estado', '']" sticky compact>
                @forelse($audits as $audit)
                    @php
                        $st = AssetAuditStatus::tryFrom($audit->status);
                        $stBadge = match($audit->status) {
                            'draft' => ['class' => 'badge-wfm-desconectado', 'icon' => 'pencil'],
                            'planned' => ['class' => 'badge-wfm-activo', 'icon' => 'calendar'],
                            'in_progress' => ['class' => 'badge-wfm-activo', 'icon' => 'play'],
                            'under_review' => ['class' => 'badge-wfm-pausa', 'icon' => 'eye'],
                            'approved' => ['class' => 'badge-wfm-adherente', 'icon' => 'check-circle'],
                            'closed' => ['class' => 'badge-wfm-desconectado', 'icon' => 'lock-closed'],
                            'cancelled' => ['class' => 'badge-wfm-critical', 'icon' => 'x-circle'],
                            default => ['class' => 'badge-wfm-desconectado', 'icon' => 'bell'],
                        };
                        $scopeLabel = AssetAuditScope::tryFrom($audit->scope_type)?->label() ?? $audit->scope_type;
                        $scopeDetail = $audit->scope_unit_name ?? $audit->scope_location_name ?? null;
                    @endphp
                    <flux:table.row :key="'audit-'.$audit->id">
                        <flux:table.cell>
                            <span class="font-mono text-xs font-semibold tabular-data text-slate-900">{{ $audit->audit_number }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span class="block max-w-56 truncate font-medium text-slate-900" title="{{ $audit->name }}">{{ $audit->name }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span class="block text-xs text-slate-700">{{ $scopeLabel }}</span>
                            @if($scopeDetail)
                                <span class="block max-w-44 truncate text-[11px] text-slate-500" title="{{ $scopeDetail }}">{{ $scopeDetail }}</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <span class="text-xs text-slate-700">{{ $audit->responsible_name ?? '—' }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span class="text-xs tabular-data text-slate-700">{{ $audit->scheduled_at ? \Carbon\Carbon::parse($audit->scheduled_at)->format('d/m/Y') : '—' }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span class="{{ $stBadge['class'] }}">
                                <flux:icon :name="$stBadge['icon']" class="h-3 w-3" aria-hidden="true" />
                                <span>{{ $st?->label() ?? $audit->status }}</span>
                            </span>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button href="{{ route('inventory.audits.show', $audit->id) }}" wire:navigate
                                variant="ghost" size="sm" icon="eye"
                                aria-label="Ver auditoría {{ $audit->audit_number }}" title="Ver detalle" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7">
                            <x-wfm.empty icon="clipboard-document-check" message="Sin auditorías"
                                description="No hay auditorías para los filtros actuales. Ajusta la búsqueda o registra una nueva." />
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
        </div>

        <div class="mt-3 flex items-center justify-between gap-2 border-t border-wfm-hairline bg-wfm-canvas px-3 py-2">
            <p class="text-xs tabular-data text-slate-500">Total: {{ $audits->total() }} auditoría(s)</p>
            @if($audits->hasPages())
                <div class="flex items-center gap-2">
                    @if($audits->onFirstPage())
                        <span class="inline-flex min-h-[28px] cursor-not-allowed items-center gap-1 rounded-[4px] border border-wfm-hairline px-2.5 text-xs text-slate-400" aria-disabled="true">‹ Anterior</span>
                    @else
                        <button type="button" wire:click="previousPage" wire:loading.attr="disabled"
                            class="inline-flex min-h-[28px] items-center gap-1 rounded-[4px] border border-wfm-strong bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-sky-600">‹ Anterior</button>
                    @endif
                    @if($audits->hasMorePages())
                        <button type="button" wire:click="nextPage" wire:loading.attr="disabled"
                            class="inline-flex min-h-[28px] items-center gap-1 rounded-[4px] border border-wfm-strong bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-sky-600">Siguiente ›</button>
                    @else
                        <span class="inline-flex min-h-[28px] cursor-not-allowed items-center gap-1 rounded-[4px] border border-wfm-hairline px-2.5 text-xs text-slate-400" aria-disabled="true">Siguiente ›</span>
                    @endif
                </div>
            @endif
        </div>
    </x-wfm.section>

    {{-- Modal de creación --}}
    <flux:modal name="create-audit-modal" wire:model="showCreateModal" class="md:w-[640px] space-y-4">
        <div>
            <flux:heading size="lg">Crear auditoría física</flux:heading>
            <flux:subheading>Define el alcance, la fecha programada y el responsable de la verificación.</flux:subheading>
        </div>

        <form wire:submit="saveAudit" class="space-y-4">
            @if (session('error'))
                <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
            @endif
            <flux:field>
                <flux:label>Nombre</flux:label>
                <flux:input wire:model="form.name" placeholder="Verificación anual 2026" />
                <flux:error name="form.name" />
            </flux:field>

            <flux:field>
                <flux:label>Descripción</flux:label>
                <flux:textarea wire:model="form.description" rows="2" />
                <flux:error name="form.description" />
            </flux:field>

            <flux:field>
                <flux:label>Alcance</flux:label>
                <flux:select wire:model.live="form.scope_type">
                    <flux:select.option value="all">Todos los activos</flux:select.option>
                    <flux:select.option value="unit">Unidad organizativa</flux:select.option>
                    <flux:select.option value="location">Ubicación física</flux:select.option>
                    <flux:select.option value="selection">Selección explícita</flux:select.option>
                </flux:select>
                <flux:error name="form.scope_type" />
            </flux:field>

            @if($form->scope_type === 'unit')
                <flux:field>
                    <flux:label>Unidad</flux:label>
                    <flux:select wire:model="form.scope_unit_id" placeholder="Selecciona una unidad">
                        @foreach($units as $unit)
                            <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.scope_unit_id" />
                </flux:field>
            @endif

            @if($form->scope_type === 'location')
                <flux:field>
                    <flux:label>Ubicación</flux:label>
                    <flux:select wire:model="form.scope_location_id" placeholder="Selecciona una ubicación">
                        @foreach($locations as $location)
                            <flux:select.option value="{{ $location->id }}">{{ $location->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.scope_location_id" />
                </flux:field>
            @endif

            @if($form->scope_type === 'selection')
                <flux:field>
                    <flux:label>Códigos patrimoniales (separados por coma o línea)</flux:label>
                    <flux:textarea wire:model="form.asset_codes" rows="3" placeholder="INV-000001, INV-000002" />
                    <flux:error name="form.asset_codes" />
                </flux:field>
            @endif

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Fecha programada</flux:label>
                    <flux:input wire:model="form.scheduled_at" type="date" />
                    <flux:error name="form.scheduled_at" />
                </flux:field>

                <flux:field>
                    <flux:label>Responsable</flux:label>
                    <flux:select wire:model="form.responsible_user_id" placeholder="Selecciona un responsable">
                        @foreach($users as $user)
                            <flux:select.option value="{{ $user->id }}">{{ $user->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.responsible_user_id" />
                </flux:field>
            </div>

            <div class="flex justify-end gap-2 border-t border-wfm-hairline pt-4">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancelar</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" icon="plus" wire:loading.attr="disabled">
                    Crear auditoría
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
