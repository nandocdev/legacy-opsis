<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Exceptions\CalibrationComparisonNotAvailableException;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;

final class TransitionCalibrationSessionToReviewingAction
{
    public function __construct(
        private readonly CheckCalibrationSessionSubmissionReadinessAction $readiness,
        private readonly DetectCalibrationDiscrepanciesAction $detectDiscrepancies,
    ) {}

    public function execute(CalibrationSession $session): CalibrationSession
    {
        return DB::transaction(function () use ($session) {
            $locked = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($locked->status === CalibrationSessionStatus::Reviewing) {
                if ($locked->comparison_unlocked_at === null) {
                    $locked->update(['comparison_unlocked_at' => now()]);
                }

                $this->detectDiscrepancies->execute($locked->refresh());

                return $locked->refresh();
            }

            if ($locked->status !== CalibrationSessionStatus::InProgress) {
                throw CalibrationComparisonNotAvailableException::forStatus($locked->status->label());
            }

            $readiness = $this->readiness->execute($locked);

            if (! $readiness['ready']) {
                throw CalibrationComparisonNotAvailableException::forReadiness();
            }

            $locked->update([
                'status' => CalibrationSessionStatus::Reviewing,
                'comparison_unlocked_at' => now(),
            ]);

            AuditLog::log($locked->withoutRelations(), 'comparison_enabled');

            $this->detectDiscrepancies->execute($locked->refresh());

            return $locked->refresh();
        });
    }
}
