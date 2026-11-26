<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyStatus;
use App\Modules\QualityModule\Enums\CalibrationDiscussionEntryType;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationDiscussionEntry;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class StartCalibrationDiscrepancyDiscussionAction
{
    public function execute(CalibrationSession $session, CalibrationDiscrepancy $discrepancy): CalibrationDiscrepancy
    {
        Gate::authorize('discuss', $session);

        return DB::transaction(function () use ($session, $discrepancy) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('La discusión solo está disponible durante la revisión de la calibración.');
            }

            $locked = CalibrationDiscrepancy::lockForUpdate()->findOrFail($discrepancy->id);

            if ($locked->calibration_session_id !== $lockedSession->id) {
                throw new InvalidArgumentException('La discrepancia no pertenece a la sesión.');
            }

            if ($locked->status->isFinal()) {
                throw new InvalidArgumentException('La discrepancia ya tiene un desenlace final.');
            }

            if ($locked->status === CalibrationDiscrepancyStatus::Open) {
                $locked->update([
                    'status' => CalibrationDiscrepancyStatus::Discussed,
                    'discussion_started_at' => now(),
                ]);

                $entry = CalibrationDiscussionEntry::create([
                    'calibration_session_id' => $lockedSession->id,
                    'calibration_discrepancy_id' => $locked->id,
                    'author_id' => auth()->id(),
                    'entry_type' => CalibrationDiscussionEntryType::StatusChange,
                    'body' => 'Discusión iniciada.',
                ]);

                AuditLog::log($locked, 'updated');
                AuditLog::log($entry, 'created');
            }

            return $locked->refresh();
        });
    }
}
