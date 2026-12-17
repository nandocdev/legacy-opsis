<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

// Resultado del despacho por lotes. Compatible hacia atrás: campos nuevos opcionales.
readonly class DispatchResult
{
    public function __construct(
        public int $dispatched = 0,
        public int $recovered = 0,
        public int $pendingDue = 0,
        public int $eligible = 0,
    ) {}
}
