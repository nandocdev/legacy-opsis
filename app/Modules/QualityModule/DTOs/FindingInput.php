<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\FindingImpact;
use InvalidArgumentException;

final readonly class FindingInput
{
    public function __construct(
        public FindingImpact $impact,
        public int $value = 0,
    ) {
        if ($value < 0) {
            throw new InvalidArgumentException('El impacto de un hallazgo no puede ser negativo.');
        }
    }
}
