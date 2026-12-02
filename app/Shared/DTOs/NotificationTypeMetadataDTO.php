<?php

declare(strict_types=1);

namespace App\Shared\DTOs;

use App\Shared\Enums\NotificationType;

readonly class NotificationTypeMetadataDTO
{
    public function __construct(
        public NotificationType $type,
        public string $code,
        public string $label,
        public string $description,
        public string $category,
        public string $suggestedSeverity,
        public bool $mandatory,
        public bool $available,
    ) {}
}
