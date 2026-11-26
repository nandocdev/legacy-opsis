<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\DTOs\RecordCalibrationAgreementStanceDTO;
use App\Modules\QualityModule\Enums\CalibrationAgreementStatus;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationStance;
use App\Modules\QualityModule\Models\CalibrationAgreement;
use App\Modules\QualityModule\Models\CalibrationAgreementStance;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class RecordCalibrationAgreementStanceAction
{
    public function execute(
        CalibrationSession $session,
        CalibrationAgreement $agreement,
        RecordCalibrationAgreementStanceDTO $dto,
    ): CalibrationAgreementStance {
        $participant = CalibrationParticipant::where('calibration_session_id', $session->id)
            ->whereKey($dto->participantId)
            ->firstOrFail();

        Gate::authorize('recordStance', [$session, $participant]);

        return DB::transaction(function () use ($session, $agreement, $dto, $participant) {
            $lockedSession = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('Solo se pueden registrar posturas durante la revisión.');
            }

            $lockedAgreement = CalibrationAgreement::where('calibration_session_id', $lockedSession->id)
                ->lockForUpdate()
                ->findOrFail($agreement->id);

            if ($lockedAgreement->status !== CalibrationAgreementStatus::Recorded) {
                throw new InvalidArgumentException('El acuerdo no admite nuevas posturas.');
            }

            if ($participant->status->value === 'withdrawn' || ! $participant->role->canEvaluate()) {
                throw new InvalidArgumentException('Solo un evaluador activo puede registrar una postura.');
            }

            if ($dto->stance === CalibrationStance::Disagrees && trim((string) $dto->justification) === '') {
                throw new InvalidArgumentException('El desacuerdo requiere justificación.');
            }

            if ($lockedAgreement->outcome === CalibrationOutcome::Consensus && $dto->stance === CalibrationStance::Disagrees) {
                throw new InvalidArgumentException('Un acuerdo de consenso no puede registrar desacuerdos. Registre un acuerdo sin consenso.');
            }

            $stance = CalibrationAgreementStance::updateOrCreate(
                [
                    'calibration_agreement_id' => $lockedAgreement->id,
                    'calibration_participant_id' => $participant->id,
                ],
                [
                    'stance' => $dto->stance,
                    'justification' => $dto->justification,
                    'recorded_by' => auth()->id(),
                    'responded_at' => now(),
                ],
            );

            AuditLog::log($stance, $stance->wasRecentlyCreated ? 'created' : 'updated');

            return $stance->load(['participant.user', 'recorder']);
        });
    }
}
