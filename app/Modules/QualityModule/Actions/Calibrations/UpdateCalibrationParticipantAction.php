<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateCalibrationParticipantAction
{
    public function execute(
        CalibrationParticipant $participant,
        CalibrationParticipantRole $role,
        ?string $notes = null,
    ): CalibrationParticipant {
        return DB::transaction(function () use ($participant, $role, $notes) {
            $locked = CalibrationParticipant::with('session')->lockForUpdate()->findOrFail($participant->id);

            if (! $locked->session->status->isEditable()) {
                throw new InvalidArgumentException('Solo se pueden editar participantes antes de iniciar la calibración.');
            }

            if ($locked->status !== CalibrationParticipantStatus::Assigned) {
                throw new InvalidArgumentException('El participante ya entregó o fue retirado.');
            }

            $locked->update([
                'role' => $role,
                'notes' => $notes,
            ]);

            AuditLog::log($locked, 'updated');

            return $locked->refresh();
        });
    }
}
