<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\CalibrationStance;

final readonly class RecordCalibrationAgreementStanceDTO
{
    public function __construct(
        public string $participantId,
        public CalibrationStance $stance,
        public ?string $justification = null,
    ) {}
}
