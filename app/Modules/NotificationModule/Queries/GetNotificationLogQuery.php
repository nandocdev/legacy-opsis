<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\Models\NotificationLog;

// NTF-008: Detalle con grafo completo precargado (destinatarios + usuarios + entregas).
// findOrFail: el inexistente es ModelNotFoundException explícita, nunca null silencioso.
class GetNotificationLogQuery
{
    public function execute(int $id): NotificationLog
    {
        return NotificationLog::query()
            ->with(['recipients.user', 'recipients.deliveries'])
            ->findOrFail($id);
    }
}
