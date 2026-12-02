<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

readonly class NotificationDeliveryHistoryFiltersDTO
{
    public function __construct(
        public ?string $from = null,
        public ?string $to = null,
        public ?string $type = null,
        public ?string $recipient = null,
        public ?string $channel = null,
        public ?string $deliveryStatus = null,
        public ?string $severity = null,
        public int $perPage = 15,
    ) {}
}
