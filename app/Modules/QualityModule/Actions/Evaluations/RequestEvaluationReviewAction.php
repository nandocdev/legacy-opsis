<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\ReviewStatus;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\DB;

final class RequestEvaluationReviewAction
{
    public function execute(Evaluation $evaluation, int $userId): Evaluation
    {
        return DB::transaction(function () use ($evaluation) {
            $locked = Evaluation::lockForUpdate()->findOrFail($evaluation->id);

            $locked->update([
                'review_status' => ReviewStatus::Requested,
            ]);

            AuditLog::log($locked, 'review_requested');

            return $locked->refresh();
        });
    }
}
