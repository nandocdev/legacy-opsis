<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RemoveCalibrationParticipantAction
{
    public function execute(CalibrationParticipant $participant): void
    {
        DB::transaction(function () use ($participant) {
            $locked = CalibrationParticipant::with('session')->lockForUpdate()->findOrFail($participant->id);

            if (! in_array($locked->session->status, [CalibrationSessionStatus::Draft, CalibrationSessionStatus::Scheduled], true)) {
                throw new InvalidArgumentException('Solo se pueden retirar participantes antes de iniciar la calibración.');
            }

            if ($locked->evaluation_id !== null) {
                throw new InvalidArgumentException('No se puede retirar un participante con evaluación asociada.');
            }

            AuditLog::log($locked, 'deleted');
            $locked->delete();
        });
    }
}
