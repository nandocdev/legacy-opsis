<div class="max-w-2xl mx-auto space-y-8">
    <flux:card>
        <div class="space-y-4">
            <flux:heading size="lg">Vinculación con Webex</flux:heading>
            <flux:text>
                Vincula tu cuenta para recibir notificaciones operacionales de OPSIS
                por mensaje directo del bot de Webex.
            </flux:text>

            @if ($account !== null)
                <flux:badge variant="success">Vinculada y verificada</flux:badge>
                <flux:description>
                    Cuenta: {{ $account['external_email'] ?? 'verificada' }}
                    · Vinculada el {{ $account['linked_at'] }}
                </flux:description>
            @else
                <flux:badge variant="warning">Sin vincular</flux:badge>
            @endif
        </div>
    </flux:card>

    @if ($account === null)
        <flux:card>
            <div class="space-y-4">
                <flux:heading>Generar código de vinculación</flux:heading>
                <flux:text>
                    Solicita un código y envíalo por mensaje directo al bot de
                    notificaciones OPSIS en Webex. El código expira en 10 minutos
                    y es de un solo uso.
                </flux:text>

                <flux:button type="button" variant="primary" wire:click="generate">
                    Generar código
                </flux:button>

                @if ($code !== null)
                    <div class="space-y-2">
                        <flux:heading size="sm">Tu código</flux:heading>
                        <div class="font-mono text-2xl tracking-widest select-all">{{ $code }}</div>
                        <flux:description>Válido hasta {{ $expiresAt }}. No lo compartas.</flux:description>
                    </div>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card>
            <div class="space-y-4">
                <flux:heading>Desvincular cuenta</flux:heading>
                <flux:text>
                    Dejarás de recibir notificaciones por Webex. El historial de la
                    vinculación se conserva por auditoría.
                </flux:text>

                <flux:button
                    type="button"
                    variant="danger"
                    wire:click="unlink"
                    wire:confirm="¿Desvincular tu cuenta de Webex?"
                >
                    Desvincular
                </flux:button>
            </div>
        </flux:card>
    @endif

    <flux:button type="button" variant="ghost" wire:click="refreshStatus">
        Actualizar estado
    </flux:button>
</div>
