<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Policies;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;

class CalibrationPolicy
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function create(User $user, Evaluation $evaluation): bool
    {
        return $user->hasPermissionTo('quality.calibrations.create')
            && $evaluation->evaluation_purpose === EvaluationPurpose::Operational
            && $evaluation->status === EvaluationStatus::Completed
            && $this->access->canAccessEvaluation($user, $evaluation);
    }
}
