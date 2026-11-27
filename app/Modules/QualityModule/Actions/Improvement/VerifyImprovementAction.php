<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Enums\ImprovementVerificationResult;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class VerifyImprovementAction
{
    public function execute(
        ImprovementPlan $plan,
        int $verifiedBy,
        ImprovementVerificationResult $result,
        ?string $evaluationId = null,
        ?string $evidence = null,
        ?string $notes = null,
    ): ImprovementPlan {
        return DB::transaction(function () use ($plan, $verifiedBy, $result, $evaluationId, $evidence, $notes) {
            $locked = ImprovementPlan::lockForUpdate()->findOrFail($plan->id);

            if ($locked->status !== ImprovementPlanStatus::Active) {
                throw new InvalidArgumentException('Solo un plan de mejora activo puede verificarse.');
            }

            if ($evaluationId !== null) {
                $evaluation = Evaluation::findOrFail($evaluationId);

                if ($evaluation->evaluation_purpose !== EvaluationPurpose::Operational) {
                    throw new InvalidArgumentException('La verificación solo puede usar evaluaciones operativas.');
                }

                if ($evaluation->status !== EvaluationStatus::Completed) {
                    throw new InvalidArgumentException('La verificación solo puede usar evaluaciones completadas.');
                }

                if ($evaluation->employee_id !== $locked->employee_id) {
                    throw new InvalidArgumentException('La evaluación de verificación pertenece a otro agente.');
                }
            }

            $locked->verifications()->create([
                'evaluation_id' => $evaluationId,
                'verified_by' => $verifiedBy,
                'verified_at' => now(),
                'result' => $result,
                'evidence' => $evidence,
                'notes' => $notes,
            ]);

            AuditLog::log($locked, 'improvement_verified');

            return $locked->refresh();
        });
    }
}
