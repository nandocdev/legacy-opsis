<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StartCalibrationSessionAction
{
    public function execute(CalibrationSession $session): CalibrationSession
    {
        return DB::transaction(function () use ($session) {
            $locked = CalibrationSession::with('eligibleParticipants')->lockForUpdate()->findOrFail($session->id);

            if (! in_array($locked->status, [CalibrationSessionStatus::Draft, CalibrationSessionStatus::Scheduled], true)) {
                throw new InvalidArgumentException('La calibración no puede iniciarse en su estado actual.');
            }

            if ($locked->eligibleParticipants->count() < 2) {
                throw new InvalidArgumentException('La calibración requiere al menos dos evaluadores activos.');
            }

            $locked->update([
                'status' => CalibrationSessionStatus::InProgress,
                'started_at' => now(),
            ]);

            AuditLog::log($locked, 'started');

            return $locked->refresh();
        });
    }
}
