<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\DTOs;

use Carbon\CarbonImmutable;

/**
 * Ventana temporal resuelta para una ejecución del ETL de CUIC.
 */
final readonly class CuicSyncWindow
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public bool $explicit = false,
        public bool $clamped = false,
    ) {}
}
