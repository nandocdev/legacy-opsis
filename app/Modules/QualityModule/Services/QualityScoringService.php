<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Services;

use App\Modules\QualityModule\DTOs\CriterionScoreInput;
use App\Modules\QualityModule\DTOs\FindingInput;
use App\Modules\QualityModule\DTOs\ScoringResult;
use App\Modules\QualityModule\Enums\FindingImpact;
use InvalidArgumentException;

final class QualityScoringService
{
    /**
     * Calcula el score de una evaluación.
     *
     * score_base = (puntos obtenidos / peso aplicable) * 100
     * score_final = aplicar reglas de hallazgos sobre score_base
     *
     * El peso efectivo de cada criterio es su peso por el peso de su sección.
     * Una sección sin peso explícito equivale a peso 1 y conserva el cálculo
     * histórico del módulo.
     *
     * @param  array<int, CriterionScoreInput>  $scores
     * @param  array<int, FindingInput>  $findings
     */
    public function calculate(
        array $scores,
        array $findings = [],
        ?int $partialCreditPercentage = null,
    ): ScoringResult {
        if ($partialCreditPercentage !== null && ($partialCreditPercentage < 0 || $partialCreditPercentage > 100)) {
            throw new InvalidArgumentException('El crédito parcial debe estar entre 0 y 100.');
        }

        $applicableWeight = 0;
        $earnedPoints = 0.0;

        foreach ($scores as $score) {
            if (! $score->answer->isApplicable()) {
                continue;
            }

            $effectiveWeight = $score->weight * $score->sectionWeight;

            $applicableWeight += $effectiveWeight;
            $earnedPoints += $effectiveWeight * $score->answer->factor($partialCreditPercentage);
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
