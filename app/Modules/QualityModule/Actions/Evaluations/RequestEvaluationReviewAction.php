<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\ReviewStatus;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\DB;

final class RequestEvaluationReviewAction
{
    public function execute(Evaluation $evaluation, int $userId): Evaluation
    {
        return DB::transaction(function () use ($evaluation) {
            $locked = Evaluation::lockForUpdate()->findOrFail($evaluation->id);

            if ($locked->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new \DomainException('Las evaluaciones de calibración no usan el flujo de revisión operativa.');
            }

            $locked->update([
                'review_status' => ReviewStatus::Requested,
            ]);

            AuditLog::log($locked, 'review_requested');

            return $locked->refresh();
        });
    }
}
