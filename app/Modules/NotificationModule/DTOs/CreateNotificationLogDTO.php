<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

use App\Shared\Enums\NotificationType;

// NTF-008: Datos de entrada para registrar una notificación lógica.
// El event_key lo provee el consumidor (NTF-012 lo generará); aquí no se infiere nada.
readonly class CreateNotificationLogDTO
{
    public function __construct(
        public NotificationType $type,
        public string $sourceModule,
        public string $eventType,
        public string $eventKey,
        public ?string $eventId = null,
        public array $context = [],
        public string $severity = 'info',
        public ?string $occurredAt = null,
        public string $status = 'pending',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            type: $data['type'] instanceof NotificationType ? $data['type'] : NotificationType::from($data['type']),
            sourceModule: $data['source_module'],
            eventType: $data['event_type'],
            eventKey: $data['event_key'],
            eventId: isset($data['event_id']) ? (string) $data['event_id'] : null,
            context: $data['context'] ?? [],
            severity: $data['severity'] ?? 'info',
            occurredAt: $data['occurred_at'] ?? null,
            status: $data['status'] ?? 'pending',
        );
    }
}
