<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

// Resultado del despacho por lotes: entregas encoladas + envíos abandonados recuperados.
readonly class DispatchResult
{
    public function __construct(
        public int $dispatched = 0,
        public int $recovered = 0,
    ) {}
}
