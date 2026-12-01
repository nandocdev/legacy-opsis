<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\DTOs\CreateNotificationLogDTO;
use App\Modules\NotificationModule\Models\NotificationLog;
use Illuminate\Support\Facades\DB;

// NTF-008: Operación compuesta atómica: log + destinatarios + entregas iniciales.
// Todo dentro de una transacción (anida las de las acciones simples vía savepoints):
// si falla cualquier parte no queda ningún registro parcial. Sin envíos, sin jobs,
// sin eventos de dominio.
final class RegisterNotificationLogAction
{
    public function __construct(
        private readonly CreateNotificationLogAction $createLog,
        private readonly CreateNotificationLogRecipientsAction $createRecipients,
        private readonly CreateNotificationLogDeliveriesAction $createDeliveries,
    ) {}

    /**
     * @param  array<int>  $userIds
     * @param  array<string>  $channels
     */
    public function execute(CreateNotificationLogDTO $dto, array $userIds, array $channels = []): NotificationLog
    {
        return DB::transaction(function () use ($dto, $userIds, $channels) {
            $log = $this->createLog->execute($dto);

            $recipients = $this->createRecipients->execute($log, $userIds);

            foreach ($recipients as $recipient) {
                $this->createDeliveries->execute($recipient, $channels);
            }

            return $log;
        });
    }
}
