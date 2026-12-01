<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Actions;

use App\Modules\NotificationModule\DTOs\CreateNotificationLogDTO;
use App\Modules\NotificationModule\Models\NotificationLog;

// NTF-008: Crea la fila lógica. No genera event_key, no resuelve destinatarios,
// no envía nada. La unicidad (event_type, event_key, type) la protege PostgreSQL;
// el conflicto se propaga como QueryException (ver RegisterNotificationLogAction).
final class CreateNotificationLogAction
{
    public function execute(CreateNotificationLogDTO $dto): NotificationLog
    {
        return NotificationLog::create([
            'type' => $dto->type,
            'source_module' => $dto->sourceModule,
            'event_type' => $dto->eventType,
            'event_key' => $dto->eventKey,
            'event_id' => $dto->eventId,
            'context' => $dto->context,
            'severity' => $dto->severity,
            'occurred_at' => $dto->occurredAt,
            'status' => $dto->status,
        ]);
    }
}
