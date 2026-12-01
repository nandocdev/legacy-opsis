<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use Illuminate\Database\Eloquent\Collection;

// NTF-010: Resultado de la orquestación. Solo identifica lo persistido;
// no implica envío ni entrega efectiva.
readonly class RegisterNotificationResult
{
    /**
     * @param  Collection<int, NotificationLogRecipient>  $recipients
     * @param  Collection<int, NotificationLogDelivery>  $deliveries
     */
    public function __construct(
        public NotificationLog $log,
        public Collection $recipients,
        public Collection $deliveries,
    ) {}

    public function recipientCount(): int
    {
        return $this->recipients->count();
    }

    public function deliveryCount(): int
    {
        return $this->deliveries->count();
    }
}
