<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

final readonly class CloseCalibrationSessionDTO
{
    public function __construct(
        public ?string $closingNotes = null,
        public ?int $consensusScore = null,
        public ?string $consensusJustification = null,
        public ?string $summary = null,
        public ?string $conclusions = null,
        public ?string $facilitatorObservations = null,
    ) {}
}
