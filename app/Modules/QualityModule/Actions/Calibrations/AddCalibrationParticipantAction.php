<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class AddCalibrationParticipantAction
{
    public function execute(
        CalibrationSession $session,
        int $userId,
        CalibrationParticipantRole $role,
        ?string $notes = null,
    ): CalibrationParticipant {
        return DB::transaction(function () use ($session, $userId, $role, $notes) {
            $locked = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if (! $locked->status->isEditable()) {
                throw new InvalidArgumentException('Solo se pueden agregar participantes antes de iniciar la calibración.');
            }

            $user = User::find($userId);

            if ($user === null) {
                throw new InvalidArgumentException('El participante seleccionado no existe.');
            }

            if (! $user->hasAnyPermission(['quality.calibrations.view', 'quality.evaluations.evaluate'])) {
                throw new InvalidArgumentException('El usuario no está autorizado para participar en calibraciones.');
            }

            $exists = CalibrationParticipant::where('calibration_session_id', $locked->id)
                ->where('user_id', $userId)
                ->exists();

            if ($exists) {
                throw new InvalidArgumentException('El usuario ya participa en esta calibración.');
            }

            $participant = CalibrationParticipant::create([
                'calibration_session_id' => $locked->id,
                'user_id' => $userId,
                'role' => $role,
                'status' => CalibrationParticipantStatus::Assigned,
                'assigned_at' => now(),
                'notes' => $notes,
            ]);

            AuditLog::log($participant, 'created');

            return $participant->load(['user', 'session']);
        });
    }
}
