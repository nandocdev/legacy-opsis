<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationScore;

final class BuildEvaluationResultAction
{
    /**
     * @return array{sections: array<int, array{name: string, score: int|null, criteria: array<int, array<string, mixed>>}>, strengths: array<int, string>, opportunities: array<int, string>, failed: array<int, string>}
     */
    public function execute(Evaluation $evaluation): array
    {
        $evaluation->loadMissing([
            'formVersion.sections.criteria.criteriaVersion.criteria',
            'scores',
            'redFlags.redFlagCriteria',
            'feedbacks.creator',
            'calibrations.creator',
        ]);

        $scores = $evaluation->scores->keyBy('criteria_version_id');
        $sections = [];
        $strengths = [];
        $opportunities = [];
        $failed = [];

        foreach ($evaluation->formVersion?->sections ?? [] as $section) {
            $criteriaRows = [];
            $applicableWeight = 0;
            $earnedPoints = 0;

            foreach ($section->criteria as $criterion) {
                /** @var EvaluationScore|null $score */
                $score = $scores->get($criterion->criteria_version_id);
                $text = $score?->criterio_text ?? $criterion->criteriaVersion?->criterio_text ?? '';

                if ($score !== null && $score->es_aplicable) {
                    $applicableWeight += $score->peso;
                    $earnedPoints += $score->puntaje_obtenido;
                }

                $criteriaRows[] = [
                    'text' => $text,
                    'code' => $criterion->criteriaVersion?->criteria?->code,
                    'weight' => $score?->peso ?? $criterion->effectiveWeight(),
                    'points' => $score?->puntaje_obtenido,
                    'answer' => $score?->respuesta,
                    'comment' => $score?->comentario,
                    'evidence' => $score?->evidencia,
                ];

                if ($score?->respuesta === EvaluationAnswer::Cumple) {
                    $strengths[] = $text;
                }

                if (in_array($score?->respuesta, [EvaluationAnswer::NoCumple, EvaluationAnswer::Parcial], true)) {
                    $opportunities[] = $text;
                    $failed[] = $text;
                }
            }

            $sections[] = [
                'name' => $section->name,
                'score' => $applicableWeight > 0 ? (int) round(($earnedPoints / $applicableWeight) * 100) : null,
                'criteria' => $criteriaRows,
            ];
        }

        return [
            'sections' => $sections,
            'strengths' => array_values(array_unique($strengths)),
            'opportunities' => array_values(array_unique($opportunities)),
            'failed' => array_values(array_unique($failed)),
        ];
    }
}
