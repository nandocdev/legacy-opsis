<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CancelCalibrationSessionAction
{
    public function execute(CalibrationSession $session, ?string $reason = null): CalibrationSession
    {
        return DB::transaction(function () use ($session, $reason) {
            $locked = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if (! $locked->status->isOpen()) {
                throw new InvalidArgumentException('La calibración ya está cerrada o cancelada.');
            }

            $locked->update([
                'status' => CalibrationSessionStatus::Cancelled,
                'cancelled_at' => now(),
                'closing_notes' => $reason ?? $locked->closing_notes,
                'closed_by' => auth()->id(),
            ]);

            AuditLog::log($locked, 'cancelled');

            return $locked->refresh();
        });
    }
}
