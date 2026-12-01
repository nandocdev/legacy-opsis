<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use Illuminate\Database\Eloquent\Collection;

// NTF-008: Entregas de un destinatario. Solo lectura: jamás modifica estados.
class GetNotificationLogDeliveriesQuery
{
    /**
     * @return Collection<int, NotificationLogDelivery>
     */
    public function execute(int $recipientId, ?string $channel = null, ?string $status = null): Collection
    {
        return NotificationLogDelivery::query()
            ->where('notification_log_recipient_id', $recipientId)
            ->when($channel !== null, fn ($q) => $q->where('channel', $channel))
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->orderBy('id')
            ->get();
    }
}
