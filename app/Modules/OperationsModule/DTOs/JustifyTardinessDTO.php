<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\DTOs;

final readonly class JustifyTardinessDTO
{
    public function __construct(
        public string $incidentId,
        public int $justifiedBy,
        public string $comment = '',
    ) {}
}
