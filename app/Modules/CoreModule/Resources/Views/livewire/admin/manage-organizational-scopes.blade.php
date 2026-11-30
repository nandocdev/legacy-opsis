<div class="space-y-6">
    <x-wfm.page-header title="Ámbitos Organizacionales de Acceso" description="Administra qué unidades organizacionales y subárboles puede consultar u operar cada usuario.">
        <x-slot:filters>
            <x-wfm.filter-bar>
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Buscar usuario por nombre o correo..." class="!w-72" />
            </x-wfm.filter-bar>
        </x-slot:filters>
    </x-wfm.page-header>

    @if(session('success'))
        <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
    @endif

    @if($errorMessage !== '')
        <flux:callout variant="danger" icon="exclamation-triangle">{{ $errorMessage }}</flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div>
            <x-wfm.section title="Usuarios Activos ({{ $users->count() }})">
                <div class="max-h-[540px] overflow-y-auto divide-y divide-slate-200">
                    @forelse($users as $u)
                        <div
                            wire:key="scope-user-{{ $u->id }}"
                            class="flex items-center justify-between py-2.5 px-2 hover:bg-slate-50 {{ $selectedUserId === $u->id ? 'bg-slate-100' : '' }}"
                        >
                            <div class="min-w-0">
                                <div class="truncate font-medium text-slate-900">{{ $u->name }}</div>
                                <div class="truncate text-xs text-slate-500">{{ $u->email }}</div>
                            </div>
                            <flux:button wire:click="selectUser({{ $u->id }})" size="sm" variant="ghost">Ámbitos</flux:button>
                        </div>
                    @empty
                        <x-wfm.empty icon="user-circle" message="No se encontraron usuarios." />
                    @endforelse
                </div>
            </x-wfm.section>
        </div>

        <div class="lg:col-span-2 space-y-6">
            @if($selectedUserId === null)
                <x-wfm.section title="Gestión de Ámbitos">
                    <x-wfm.empty icon="shield-check" message="Selecciona un usuario para consultar y administrar sus ámbitos organizacionales." />
                </x-wfm.section>
            @else
                <x-wfm.section title="Alcance Efectivo Resuelto">
                    @if($context?->allowsAll())
                        <flux:callout variant="info" icon="shield-check">
                            Este usuario posee privilegios administrativos globales (`admin`). Tiene acceso a todas las unidades organizacionales activas.
                        </flux:callout>
                    @elseif($context !== null && $context->accessibleUnitIds !== [])
                        <div class="flex flex-wrap gap-2">
                            @foreach($context->accessibleUnitIds as $unitId)
                                <flux:badge wire:key="eff-unit-{{ $unitId }}" size="sm" color="zinc">
                                    {{ $unitLabels[$unitId] ?? "Unidad #{$unitId}" }}
                                </flux:badge>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-500">Sin unidades accesibles vigentes (denegación por defecto).</p>
                    @endif
                </x-wfm.section>

                <x-wfm.section title="{{ $editingScopeId === null ? 'Conceder Ámbito Organizacional' : 'Modificar Ámbito #' . $editingScopeId }}">
                    <form wire:submit="saveScope" class="space-y-4">
                        @if($editingScopeId === null)
                            <flux:select wire:model="organizationalUnitId" label="Unidad Organizacional" required>
                                <flux:select.option value="">Seleccionar unidad activa...</flux:select.option>
                                @foreach($units as $u)
                                    <flux:select.option value="{{ $u['id'] }}">{{ $u['label'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        @endif

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <flux:input wire:model="validFrom" type="date" label="Vigencia desde" required />
                            <flux:input wire:model="validUntil" type="date" label="Vigencia hasta (opcional)" />
                        </div>

                        <flux:checkbox wire:model="includeDescendants" label="Incluir unidades descendientes (acceso jerárquico)" />

                        <flux:textarea wire:model="reason" label="Motivo / Justificación" rows="2" />

                        <div class="flex justify-end gap-2">
                            @if($editingScopeId !== null)
                                <flux:button type="button" wire:click="cancelEdit" variant="ghost">Cancelar edición</flux:button>
                            @endif
                            <flux:button type="submit" variant="primary">
                                {{ $editingScopeId === null ? 'Conceder Ámbito' : 'Guardar Cambios' }}
                            </flux:button>
                        </div>
                    </form>
                </x-wfm.section>

                <x-wfm.section title="Historial de Ámbitos ({{ count($scopes) }})">
                    <div class="divide-y divide-slate-200 text-sm">
                        @forelse($scopes as $scope)
                            <div wire:key="scope-row-{{ $scope->id }}" class="flex items-center justify-between py-3 gap-4">
                                <div>
                                    <div class="font-medium text-slate-900">
                                        {{ $unitLabels[$scope->organizationalUnitId] ?? "Unidad #{$scope->organizationalUnitId}" }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $scope->includeDescendants ? 'Jerárquico (incluye descendientes)' : 'Solo unidad directa' }}
                                        · Vigencia: {{ $scope->validFrom }} → {{ $scope->validUntil ?? 'Indefinida' }}
                                    </div>
                                    @if($scope->revokedAt)
                                        <div class="text-xs text-red-600">Revocado: {{ $scope->revokedAt }}</div>
                                    @endif
                                    @if($scope->reason)
                                        <div class="text-xs text-slate-600 mt-0.5">{{ $scope->reason }}</div>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-wfm.agent-status
                                        :status="$scope->isCurrentlyEffective ? 'available' : 'offline'"
                                        :label="$scope->revokedAt ? 'Revocado' : ($scope->isCurrentlyEffective ? 'Vigente' : 'No vigente')"
                                        size="xs"
                                    />
                                    @if($scope->revokedAt === null)
                                        <flux:button wire:click="editScope({{ $scope->id }})" size="sm" variant="ghost" icon="pencil-square" />
                                        <flux:button wire:click="revokeScope({{ $scope->id }})" size="sm" variant="ghost" icon="no-symbol" title="Revocar" />
                                    @endif
                                </div>
                            </div>
                        @empty
                            <x-wfm.empty icon="shield-exclamation" message="El usuario no tiene ámbitos organizacionales registrados." />
                        @endforelse
                    </div>
                </x-wfm.section>
            @endif
        </div>
    </div>
</div>
