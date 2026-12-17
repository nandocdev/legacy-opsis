<div class="space-y-6">
    <x-wfm.page-header
        title="Vinculaciones de canales"
        description="Supervisión administrativa de cuentas vinculadas a canales de notificación."
    />

    <flux:callout icon="information-circle" variant="secondary">
        <flux:callout.heading>Alcance administrativo</flux:callout.heading>
        <flux:callout.text>
            Esta vista permite consultar y desvincular cuentas. No verifica identidades Webex ni activa cuentas saltándose la verificación.
            Las deliveries pendientes que se procesen sin una cuenta activa y verificada terminarán en <code>skipped</code> con <code>no-linked-account</code>.
        </flux:callout.text>
    </flux:callout>

    <x-wfm.section>
        <div class="flex flex-col gap-3 md:flex-row md:items-end mb-4">
            <div class="flex-1">
                <flux:input wire:model.live.debounce.300ms="search" label="Búsqueda" placeholder="Usuario, email o identificador externo" />
            </div>
            <div class="w-full md:w-56">
                <flux:select wire:model.live="channel" label="Canal">
                    @foreach($channelOptions as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full md:w-64">
                <flux:select wire:model.live="status" label="Estado">
                    @foreach($statusOptions as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        @if($isNoLinked)
            <x-wfm.table :headers="['Usuario', 'Email', 'Canal', 'Estado']" compact>
                @forelse($usersWithoutAccount as $user)
                    <flux:table.row :key="'u-'.$user->id">
                        <flux:table.cell>
                            <p class="text-xs font-medium text-wfm-navy-800 dark:text-white">{{ $user->name }}</p>
                        </flux:table.cell>
                        <flux:table.cell class="text-xs text-wfm-surface-muted">{{ $user->email }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="green">{{ strtoupper($channel !== '' ? $channel : 'webex') }}</flux:badge></flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="zinc">Sin vinculación activa</flux:badge></flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4"><x-wfm.empty icon="user-group" message="No hay usuarios sin vinculación activa para el filtro." /></flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
            <div class="mt-4">{{ $usersWithoutAccount->links() }}</div>
        @else
            <x-wfm.table :headers="['Usuario', 'Canal', 'Identidad externa', 'Estado', 'Fechas', '']" compact>
                @forelse($accounts as $account)
                    @php
                        $statusLabel = ! $account->is_active ? 'Inactiva / desvinculada' : ($account->is_verified ? 'Verificada' : 'Pendiente de verificación');
                        $statusColor = ! $account->is_active ? 'zinc' : ($account->is_verified ? 'emerald' : 'amber');
                        $externalId = $account->external_user_id;
                        $maskedId = strlen($externalId) > 12 ? substr($externalId, 0, 6).'…'.substr($externalId, -4) : $externalId;
                    @endphp
                    <flux:table.row :key="$account->id">
                        <flux:table.cell>
                            <div>
                                <p class="text-xs font-medium text-wfm-navy-800 dark:text-white">{{ $account->user?->name ?? 'Usuario #'.$account->user_id }}</p>
                                <p class="text-[10px] text-wfm-surface-muted">{{ $account->user?->email ?? '—' }}</p>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="green">{{ strtoupper($account->channel) }}</flux:badge></flux:table.cell>
                        <flux:table.cell>
                            <div>
                                <p class="text-xs text-wfm-navy-700 dark:text-zinc-200">{{ $account->external_email ?? '—' }}</p>
                                <p class="text-[10px] text-wfm-surface-muted font-mono" title="Identificador externo enmascarado">{{ $maskedId }}</p>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$statusColor">{{ $statusLabel }}</flux:badge></flux:table.cell>
                        <flux:table.cell>
                            <div class="text-[10px] text-wfm-surface-muted space-y-0.5">
                                <div>Vinculada: {{ $account->linked_at?->format('Y-m-d H:i') ?? '—' }}</div>
                                <div>Verificada: {{ $account->verified_at?->format('Y-m-d H:i') ?? '—' }}</div>
                                <div>Desvinculada: {{ $account->unlinked_at?->format('Y-m-d H:i') ?? '—' }}</div>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if($account->is_active)
                                <flux:button
                                    wire:click="unlink({{ $account->id }})"
                                    wire:confirm="¿Desvincular esta cuenta? La acción se auditará y las deliveries futuras sin cuenta activa/verificada quedarán como skipped (no-linked-account)."
                                    variant="danger"
                                    size="sm"
                                >
                                    Desvincular
                                </flux:button>
                            @else
                                <span class="text-[10px] text-wfm-surface-muted">Sin acciones</span>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6"><x-wfm.empty icon="link" message="No hay vinculaciones para los filtros seleccionados." /></flux:table.cell>
                    </flux:table.row>
                @endforelse
            </x-wfm.table>
            <div class="mt-4">{{ $accounts->links() }}</div>
        @endif
    </x-wfm.section>
</div>
