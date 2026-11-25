<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Services;

use App\Modules\QualityModule\DTOs\CriterionScoreInput;
use App\Modules\QualityModule\DTOs\FindingInput;
use App\Modules\QualityModule\DTOs\ScoringResult;
use App\Modules\QualityModule\Enums\FindingImpact;

final class QualityScoringService
{
    /**
     * Calcula el score de una evaluación.
     *
     * score_base = (puntos obtenidos / peso aplicable) * 100
     * score_final = aplicar reglas de hallazgos sobre score_base
     *
     * @param  array<int, CriterionScoreInput>  $scores
     * @param  array<int, FindingInput>  $findings
     */
    public function calculate(array $scores, array $findings = []): ScoringResult
    {
        $applicableWeight = 0;
        $earnedPoints = 0.0;

        foreach ($scores as $score) {
            if (! $score->answer->isApplicable()) {
                continue;
            }

            $applicableWeight += $score->weight;
            $earnedPoints += $score->weight * $score->answer->factor();
        }

        $scoreBase = $applicableWeight > 0
            ? (int) round(($earnedPoints / $applicableWeight) * 100)
            : 0;

        $penalty = 0;
        $cap = null;
        $requiresReview = false;

        foreach ($findings as $finding) {
            if ($finding->impact === FindingImpact::Penalty) {
                $penalty += $finding->value;
            }

            if ($finding->impact === FindingImpact::Cap) {
                $cap = $cap === null ? $finding->value : min($cap, $finding->value);
            }

            if ($finding->impact === FindingImpact::RequiresReview) {
                $requiresReview = true;
            }
        }

        $scoreFinal = $scoreBase - $penalty;

        if ($cap !== null) {
            $scoreFinal = min($scoreFinal, $cap);
        }

        return new ScoringResult(
            scoreBase: $this->clamp($scoreBase),
            scoreFinal: $this->clamp($scoreFinal),
            maxScoreApplicable: $applicableWeight,
            penaltyApplied: $penalty,
            requiresReview: $requiresReview,
        );
    }

    private function clamp(int $score): int
    {
        return max(0, min(100, $score));
    }
}
