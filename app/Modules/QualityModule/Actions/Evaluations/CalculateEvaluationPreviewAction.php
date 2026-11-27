<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\QualityModule\DTOs\CriterionScoreInput;
use App\Modules\QualityModule\DTOs\FindingInput;
use App\Modules\QualityModule\DTOs\ScoringResult;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use App\Modules\QualityModule\Services\QualityScoringService;

final class CalculateEvaluationPreviewAction
{
    public function __construct(
        private readonly QualityScoringService $scoring,
    ) {}

    /**
     * @param  array<string, array{respuesta?: string|null}>  $answers
     * @param  array<int, string>  $redFlagIds
     */
    public function execute(FormVersion $formVersion, array $answers, array $redFlagIds = []): ScoringResult
    {
        $scoreInputs = [];

        foreach ($formVersion->sections as $section) {
            foreach ($section->criteria as $criterion) {
                $raw = $answers[$criterion->criteria_version_id]['respuesta'] ?? null;
                $answer = $raw !== null && $raw !== ''
                    ? EvaluationAnswer::from($raw)
                    : EvaluationAnswer::NoCumple;

                $scoreInputs[] = new CriterionScoreInput(
                    $criterion->effectiveWeight(),
                    $answer,
                    $section->effectiveWeight(),
                );
            }
        }

        $redFlags = RedFlagCriteria::whereIn('id', $redFlagIds)->get();

        $findings = $redFlags->map(function (RedFlagCriteria $redFlag) {
            $impact = $redFlag->impact_type instanceof FindingImpact
                ? $redFlag->impact_type
                : (FindingImpact::tryFrom((string) $redFlag->impact_type) ?? FindingImpact::Penalty);

            return new FindingInput($impact, (int) ($redFlag->impact_value ?? $redFlag->perdida));
        })->all();

        return $this->scoring->calculate(
            $scoreInputs,
            $findings,
            $formVersion->effectivePartialCreditPercentage(),
        );
    }
}
