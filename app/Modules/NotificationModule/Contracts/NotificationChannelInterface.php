<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Contracts;

use App\Modules\NotificationModule\DTOs\ChannelDeliveryContext;
use App\Modules\NotificationModule\DTOs\ChannelSendResult;

// Contrato de canal de entrega. El dispatcher y el Job solo conocen esto;
// incorporar un canal nuevo = implementar la interfaz + registrarla en el provider.
interface NotificationChannelInterface
{
    // Nombre canónico del canal (coincide con `notification_log_deliveries.channel`).
    public function name(): string;

    // Si el canal exige cuenta vinculada (Webex: sí). Sin cuenta válida no se envía.
    public function requiresLinkedAccount(): bool;

    // Ejecuta el envío. Nunca lanza por causas de transporte: las devuelve en el resultado.
    public function send(ChannelDeliveryContext $context): ChannelSendResult;
}
