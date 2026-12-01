<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\Models\NotificationLog;
use App\Modules\NotificationModule\Models\NotificationLogRecipient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

// NTF-008: Registra destinatarios de un log existente. Recibe IDs explícitos:
// no resuelve equipos, supervisores ni estructuras. Atómico (transacción propia,
// anidable en la operación compuesta).
final class CreateNotificationLogRecipientsAction
{
    /**
     * @param  array<int>  $userIds
     * @return Collection<int, NotificationLogRecipient>
     */
    public function execute(NotificationLog $log, array $userIds): Collection
    {
        return DB::transaction(function () use ($log, $userIds) {
            $recipients = new Collection;

            foreach (array_values(array_unique($userIds)) as $userId) {
                $recipients->push(NotificationLogRecipient::create([
                    'notification_log_id' => $log->id,
                    'user_id' => $userId,
                    'status' => 'pending',
                ]));
            }

            return $recipients;
        });
    }
}
