<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\QualityModule\Enums\InteractionEligibility;

final readonly class InteractionEligibilityResult
{
    public function __construct(
        public InteractionEligibility $eligibility,
        public string $reason,
        public ?int $callRecordId = null,
        public ?string $evaluationId = null,
    ) {}

    public function isEligible(): bool
    {
        return $this->eligibility === InteractionEligibility::Eligible;
    }
}
