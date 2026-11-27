<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\RecordCalibrationRecommendationDTO;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationRecommendation;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class RecordCalibrationRecommendationAction
{
    public function execute(CalibrationSession $session, RecordCalibrationRecommendationDTO $dto): CalibrationRecommendation
    {
        Gate::authorize('manageRecommendations', $session);

        return DB::transaction(function () use ($session, $dto) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('Solo se pueden registrar recomendaciones durante la revisión.');
            }

            if (trim($dto->title) === '' || trim($dto->description) === '') {
                throw new InvalidArgumentException('La recomendación requiere título y descripción.');
            }

            if ($dto->criteriaVersionId !== null && ! $this->criteriaBelongsToSession($lockedSession, $dto->criteriaVersionId)) {
                throw new InvalidArgumentException('El criterio no pertenece a la versión de formulario de la sesión.');
            }

            if ($dto->followUpUserId !== null && ! User::whereKey($dto->followUpUserId)->exists()) {
                throw new InvalidArgumentException('El responsable de seguimiento no existe.');
            }

            $discrepancies = $this->discrepanciesForSession($lockedSession, $dto->discrepancyIds);
            $followUpAt = $dto->followUpAt !== null ? Carbon::parse($dto->followUpAt) : null;

            $recommendation = CalibrationRecommendation::create([
                'calibration_session_id' => $lockedSession->id,
                'criteria_version_id' => $dto->criteriaVersionId,
                'type' => $dto->type,
                'title' => $dto->title,
                'description' => $dto->description,
                'reason' => $dto->reason,
                'priority' => $dto->priority,
                'status' => $dto->status,
                'follow_up_user_id' => $dto->followUpUserId,
                'follow_up_at' => $followUpAt,
                'observations' => $dto->observations,
                'recorded_by' => auth()->id(),
            ]);

            $recommendation->discrepancies()->sync($discrepancies->pluck('id')->all());

            AuditLog::log($recommendation, 'created');

            return $recommendation->load(['criteriaVersion.criteria', 'discrepancies', 'followUpUser', 'recorder']);
        });
    }

    private function criteriaBelongsToSession(CalibrationSession $session, string $criteriaVersionId): bool
    {
        return $session->formVersion()
            ->whereHas('sections.criteria', fn ($query) => $query->where('criteria_version_id', $criteriaVersionId))
            ->exists();
    }

    /**
     * @param  array<int, string>  $ids
     */
    private function discrepanciesForSession(CalibrationSession $session, array $ids)
    {
        $ids = array_values(array_unique(array_filter($ids)));

        if ($ids === []) {
            return collect();
        }

        $discrepancies = CalibrationDiscrepancy::where('calibration_session_id', $session->id)
            ->whereIn('id', $ids)
            ->get();

        if ($discrepancies->count() !== count($ids)) {
            throw new InvalidArgumentException('Una o más discrepancias no pertenecen a la sesión.');
        }

        return $discrepancies;
    }
}
