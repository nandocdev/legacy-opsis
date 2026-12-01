<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

use App\Shared\Enums\NotificationType;

// NTF-010: Solicitud de orquestación. El event_key se recibe y valida, no se genera
// (NTF-012). Los canales se registran tal cual se solicitan: el filtrado por canal
// habilitado pertenece al dispatcher (fase posterior), no hay política documentada aquí.
readonly class RegisterNotificationRequest
{
    /**
     * @param  array<string>  $channels
     */
    public function __construct(
        public NotificationType $type,
        public string $sourceModule,
        public string $eventType,
        public string $eventKey,
        public RecipientReferences $references,
        public array $channels = [],
        public ?string $eventId = null,
        public array $context = [],
        public string $severity = 'info',
        public ?string $occurredAt = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $references = $data['references'] instanceof RecipientReferences
            ? $data['references']
            : new RecipientReferences(
                userIds: $data['references']['userIds'] ?? $data['references']['user_ids'] ?? [],
                employeeIds: $data['references']['employeeIds'] ?? $data['references']['employee_ids'] ?? [],
                teamIds: $data['references']['teamIds'] ?? $data['references']['team_ids'] ?? [],
            );

        return new self(
            type: $data['type'] instanceof NotificationType ? $data['type'] : NotificationType::from($data['type']),
            sourceModule: $data['source_module'],
            eventType: $data['event_type'],
            eventKey: $data['event_key'],
            references: $references,
            channels: $data['channels'] ?? [],
            eventId: isset($data['event_id']) ? (string) $data['event_id'] : null,
            context: $data['context'] ?? [],
            severity: $data['severity'] ?? 'info',
            occurredAt: $data['occurred_at'] ?? null,
        );
    }
}
