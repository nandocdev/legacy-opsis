<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Services;

/**
 * Política centralizada de activación/coexistencia del NotificationModule.
 *
 * Separa tres decisiones: registro, creación/activación de entregas y procesamiento.
 * No acopla NM a notification_configs legacy; no modifica comportamiento de legacy.
 */
final class NotificationActivationPolicy
{
    public function isSystemEnabled(): bool
    {
        return (bool) config('notifications.enabled', false);
    }

    public function isChannelEnabled(string $channel): bool
    {
        return (bool) config("notifications.channels.{$channel}.enabled", true);
    }

    /**
     * Registro del hecho en NM (log/recipients). Se preserva trazabilidad incluso
     * con sistema deshabilitado, salvo que se defina política más restrictiva.
     */
    public function canRegister(): bool
    {
        return true;
    }

    /**
     * Puede crearse una entrega para el canal. Requiere sistema y canal habilitados.
     * Si no puede, la entrega se crea como skipped (terminal, no recuperable auto)
     * solo cuando la omisión es definitiva; para deshabilitación temporal usar
     * shouldProcessDelivery/canDispatchChannel.
     */
    public function canCreateDelivery(string $channel): bool
    {
        return $this->isSystemEnabled() && $this->isChannelEnabled($channel);
    }

    /**
     * El dispatcher puede encolar entregas pendientes del canal.
     */
    public function canDispatchChannel(string $channel): bool
    {
        return $this->isSystemEnabled() && $this->isChannelEnabled($channel);
    }

    /**
     * El Job puede procesar una entrega reclamada/en cola ahora.
     */
    public function canProcessDelivery(string $channel): bool
    {
        return $this->isSystemEnabled() && $this->isChannelEnabled($channel);
    }

    public function disabledReason(string $channel): string
    {
        if (! $this->isSystemEnabled()) {
            return 'system-disabled';
        }

        if (! $this->isChannelEnabled($channel)) {
            return 'channel-disabled';
        }

        return 'disabled';
    }
}
