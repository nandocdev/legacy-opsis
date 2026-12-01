<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\Models\NotificationLogDelivery;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

// NTF-008: Crea las entregas iniciales de un destinatario para los canales dados.
// No elige canales ni envía nada. Una fila por (destinatario, canal) — los reintentos
// futuros actualizan la fila (DEC-003), nunca crean otra.
final class CreateNotificationLogDeliveriesAction
{
    /**
     * @param  array<string>  $channels
     * @return Collection<int, NotificationLogDelivery>
     */
    public function execute(NotificationLogRecipient $recipient, array $channels): Collection
    {
        return DB::transaction(function () use ($recipient, $channels) {
            $deliveries = new Collection;

            foreach (array_values(array_unique($channels)) as $channel) {
                $deliveries->push(NotificationLogDelivery::create([
                    'notification_log_recipient_id' => $recipient->id,
                    'channel' => $channel,
                    'status' => 'pending',
                    'attempts' => 0,
                ]));
            }

            return $deliveries;
        });
    }
}
