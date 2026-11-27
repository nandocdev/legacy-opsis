<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class WithdrawCalibrationParticipantAction
{
    public function execute(CalibrationParticipant $participant, ?string $reason = null): CalibrationParticipant
    {
        return DB::transaction(function () use ($participant, $reason) {
            $locked = CalibrationParticipant::with('session')->lockForUpdate()->findOrFail($participant->id);

            if (! $locked->session->status->isOpen()) {
                throw new InvalidArgumentException('La calibración ya está cerrada.');
            }

            if (! $locked->canWithdraw()) {
                throw new InvalidArgumentException('El participante no puede retirarse en su estado actual.');
            }

            $locked->update([
                'status' => CalibrationParticipantStatus::Withdrawn,
                'withdrawn_at' => now(),
                'notes' => $reason ?? $locked->notes,
            ]);

            AuditLog::log($locked, 'withdrawn');

            return $locked->refresh();
        });
    }
}
