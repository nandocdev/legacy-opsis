<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\DTOs\UpdateCalibrationAgreementDTO;
use App\Modules\QualityModule\Enums\CalibrationAgreementStatus;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationStance;
use App\Modules\QualityModule\Models\CalibrationAgreement;
use App\Modules\QualityModule\Models\CalibrationAgreementStance;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class UpdateCalibrationAgreementAction
{
    public function execute(
        CalibrationSession $session,
        CalibrationAgreement $agreement,
        UpdateCalibrationAgreementDTO $dto,
    ): CalibrationAgreement {
        Gate::authorize('manageAgreements', $session);

        return DB::transaction(function () use ($session, $agreement, $dto) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('Solo se pueden actualizar acuerdos durante la revisión.');
            }

            $lockedAgreement = CalibrationAgreement::where('calibration_session_id', $lockedSession->id)
                ->lockForUpdate()
                ->findOrFail($agreement->id);

            if ($lockedAgreement->status !== CalibrationAgreementStatus::Recorded) {
                throw new InvalidArgumentException('Solo se pueden actualizar acuerdos vigentes.');
            }

            if (trim($dto->interpretation) === '' || trim($dto->justification) === '') {
                throw new InvalidArgumentException('El acuerdo requiere interpretación y justificación.');
            }

            if ($dto->criteriaVersionId !== null && ! $this->criteriaBelongsToSession($lockedSession, $dto->criteriaVersionId)) {
                throw new InvalidArgumentException('El criterio no pertenece a la versión de formulario de la sesión.');
            }

            if ($dto->formSectionId !== null && ! $this->sectionBelongsToSession($lockedSession, $dto->formSectionId)) {
                throw new InvalidArgumentException('La sección no pertenece a la versión de formulario de la sesión.');
            }

            if ($dto->outcome === CalibrationOutcome::Consensus
                && CalibrationAgreementStance::where('calibration_agreement_id', $lockedAgreement->id)
                    ->where('stance', CalibrationStance::Disagrees->value)
                    ->exists()) {
                throw new InvalidArgumentException('No se puede convertir en consenso un acuerdo con desacuerdos registrados.');
            }

            $discrepancies = $this->discrepanciesForSession($lockedSession, $dto->discrepancyIds);

            $lockedAgreement->update([
                'criteria_version_id' => $dto->criteriaVersionId,
                'form_section_id' => $dto->formSectionId,
                'outcome' => $dto->outcome,
                'interpretation' => $dto->interpretation,
                'agreed_answer' => $dto->agreedAnswer?->value,
                'justification' => $dto->justification,
                'evidence' => $dto->evidence,
                'observations' => $dto->observations,
            ]);

            $lockedAgreement->discrepancies()->sync($discrepancies->pluck('id')->all());

            AuditLog::log($lockedAgreement, 'updated');

            return $lockedAgreement->refresh()->load([
                'criteriaVersion.criteria',
                'formSection',
                'discrepancies',
                'stances.participant.user',
            ]);
        });
    }

    private function criteriaBelongsToSession(CalibrationSession $session, string $criteriaVersionId): bool
    {
        return $session->formVersion()
            ->whereHas('sections.criteria', fn ($query) => $query->where('criteria_version_id', $criteriaVersionId))
            ->exists();
    }

    private function sectionBelongsToSession(CalibrationSession $session, string $formSectionId): bool
    {
        return $session->formVersion()
            ->whereHas('sections', fn ($query) => $query->whereKey($formSectionId))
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
