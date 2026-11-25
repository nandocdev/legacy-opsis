<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use DomainException;
use Illuminate\Support\Facades\DB;

final class ReopenEvaluationAction
{
    public function execute(Evaluation $evaluation, int $userId): Evaluation
    {
        return DB::transaction(function () use ($evaluation, $userId) {
            $locked = Evaluation::lockForUpdate()->findOrFail($evaluation->id);

            if ($locked->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new DomainException('Las evaluaciones de calibración no se reabren desde el flujo ordinario.');
            }

            if ($locked->status !== EvaluationStatus::Completed) {
                throw new DomainException('Solo se pueden reabrir evaluaciones completadas.');
            }

            $locked->update([
                'status' => EvaluationStatus::InProgress,
                'reopened_at' => now(),
                'reopened_by' => $userId,
            ]);

            AuditLog::log($locked, 'reopened');

            return $locked->refresh();
        });
    }
}
