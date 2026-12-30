<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\QualityModule\DTOs\RecordCalibrationAgreementDTO;
use App\Modules\QualityModule\Enums\CalibrationAgreementStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Models\CalibrationAgreement;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Shared\Contracts\Audit\AuditWriterInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class RecordCalibrationAgreementAction
{
    public function execute(CalibrationSession $session, RecordCalibrationAgreementDTO $dto): CalibrationAgreement
    {
        Gate::authorize('manageAgreements', $session);

        return DB::transaction(function () use ($session, $dto) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('Solo se pueden registrar acuerdos durante la revisión.');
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

            $discrepancies = $this->discrepanciesForSession($lockedSession, $dto->discrepancyIds);

            $agreement = CalibrationAgreement::create([
                'calibration_session_id' => $lockedSession->id,
                'criteria_version_id' => $dto->criteriaVersionId,
                'form_section_id' => $dto->formSectionId,
                'outcome' => $dto->outcome,
                'status' => CalibrationAgreementStatus::Recorded,
                'interpretation' => $dto->interpretation,
                'agreed_answer' => $dto->agreedAnswer?->value,
                'justification' => $dto->justification,
                'evidence' => $dto->evidence,
                'observations' => $dto->observations,
                'recorded_by' => auth()->id(),
                'decided_at' => now(),
            ]);

            $agreement->discrepancies()->sync($discrepancies->pluck('id')->all());

            app(AuditWriterInterface::class)->log($agreement, 'created');

            foreach ($discrepancies as $discrepancy) {
                app(AuditWriterInterface::class)->log($discrepancy, 'agreement_linked');
            }

            return $agreement->load(['criteriaVersion.criteria', 'formSection', 'discrepancies', 'stances.participant.user']);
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
