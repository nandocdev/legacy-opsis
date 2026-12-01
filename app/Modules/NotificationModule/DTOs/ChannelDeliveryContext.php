<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

// Contexto que el Job entrega al adaptador. Sin modelos Eloquent: identificadores
// y datos planos, seguros de serializar y de reconstruir.
readonly class ChannelDeliveryContext
{
    public function __construct(
        public int $deliveryId,
        public string $channel,
        public int $userId,
        public ?string $externalUserId = null,
        public ?string $externalEmail = null,
        public string $notificationType = '',
        public string $sourceModule = '',
        public string $severity = 'info',
        public array $context = [],
        public ?string $occurredAt = null,
    ) {}
}
