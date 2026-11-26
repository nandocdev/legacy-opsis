<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\UpdateCalibrationRecommendationDTO;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationRecommendation;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class UpdateCalibrationRecommendationAction
{
    public function execute(
        CalibrationSession $session,
        CalibrationRecommendation $recommendation,
        UpdateCalibrationRecommendationDTO $dto,
    ): CalibrationRecommendation {
        Gate::authorize('manageRecommendations', $session);

        return DB::transaction(function () use ($session, $recommendation, $dto) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('Solo se pueden actualizar recomendaciones durante la revisión.');
            }

            $locked = CalibrationRecommendation::where('calibration_session_id', $lockedSession->id)
                ->lockForUpdate()
                ->findOrFail($recommendation->id);

            if (! $locked->status->canTransitionTo($dto->status)) {
                throw new InvalidArgumentException('La transición de estado de la recomendación no es válida.');
            }

            if ($dto->followUpUserId !== null && ! User::whereKey($dto->followUpUserId)->exists()) {
                throw new InvalidArgumentException('El responsable de seguimiento no existe.');
            }

            $locked->update([
                'status' => $dto->status,
                'priority' => $dto->priority,
                'follow_up_user_id' => $dto->followUpUserId,
                'follow_up_at' => $dto->followUpAt !== null ? Carbon::parse($dto->followUpAt) : null,
                'observations' => $dto->observations,
            ]);

            AuditLog::log($locked, 'updated');

            return $locked->refresh()->load(['criteriaVersion.criteria', 'discrepancies', 'followUpUser', 'recorder']);
        });
    }
}
