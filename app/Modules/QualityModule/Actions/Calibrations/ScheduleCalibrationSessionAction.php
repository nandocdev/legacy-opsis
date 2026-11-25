<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ScheduleCalibrationSessionAction
{
    public function execute(CalibrationSession $session, string $scheduledAt): CalibrationSession
    {
        return DB::transaction(function () use ($session, $scheduledAt) {
            $locked = CalibrationSession::with('eligibleParticipants')->lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CalibrationSessionStatus::Draft, CalibrationSessionStatus::Scheduled], true)) {
                throw new InvalidArgumentException('La calibración no puede programarse en su estado actual.');
            }

            if ($locked->eligibleParticipants->count() < 2) {
                throw new InvalidArgumentException('La calibración requiere al menos dos evaluadores activos.');
            }

            $locked->update([
                'status' => CalibrationSessionStatus::Scheduled,
                'scheduled_at' => $scheduledAt,
            ]);

            AuditLog::log($locked, 'scheduled');

            return $locked->refresh();
        });
    }
}
