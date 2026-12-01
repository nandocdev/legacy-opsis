<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

use App\Shared\Enums\NotificationType;

// NTF-008: Filtros tipados para el listado de notificaciones (todos opcionales).
readonly class NotificationLogFiltersDTO
{
    public function __construct(
        public ?NotificationType $type = null,
        public ?string $eventType = null,
        public ?string $severity = null,
        public ?string $status = null,
        public ?int $userId = null,
        public ?string $from = null,
        public ?string $to = null,
        public int $perPage = 15,
    ) {}
}
