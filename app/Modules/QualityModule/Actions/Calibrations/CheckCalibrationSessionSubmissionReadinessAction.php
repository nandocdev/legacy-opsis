<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Evaluation;

final class CheckCalibrationSessionSubmissionReadinessAction
{
    /**
     * @return array{ready: bool, required: int, submitted: int, pending: int, invalid: array<int, string>}
     */
    public function execute(CalibrationSession $session): array
    {
        $session->load(['participants.evaluation', 'participants.user']);

        $required = $session->participants
            ->filter(fn (CalibrationParticipant $participant) => $participant->role->canEvaluate()
                && $participant->status !== CalibrationParticipantStatus::Withdrawn)
            ->values();

        $submitted = 0;
        $invalid = [];
        $sessionAvailable = in_array($session->status, [
            CalibrationSessionStatus::InProgress,
            CalibrationSessionStatus::Reviewing,
            CalibrationSessionStatus::Completed,
        ], true);
        $owners = CalibrationParticipant::whereIn(
            'evaluation_id',
            $required->pluck('evaluation_id')->filter()->all(),
        )->pluck('id', 'evaluation_id');

        foreach ($required as $participant) {
            $evaluation = $participant->evaluation;

            if ($participant->status !== CalibrationParticipantStatus::Submitted) {
                continue;
            }

            $reason = $this->invalidReason($session, $participant, $evaluation, $owners->all());

            if ($reason !== null) {
                $invalid[$participant->id] = $reason;

                continue;
            }

            $submitted++;
        }

        $requiredCount = $required->count();
        $ready = $sessionAvailable
            && $requiredCount >= 2
            && $submitted === $requiredCount
            && $invalid === [];

        return [
            'ready' => $ready,
            'required' => $requiredCount,
            'submitted' => $submitted,
            'pending' => max(0, $requiredCount - $submitted),
            'invalid' => $invalid,
        ];
    }

    private function invalidReason(
        CalibrationSession $session,
        CalibrationParticipant $participant,
        ?Evaluation $evaluation,
        array $owners,
    ): ?string {
        if ($participant->evaluation_id === null || $evaluation === null) {
            return 'Participación entregada sin evaluación asociada.';
        }

        if ($evaluation->evaluation_purpose !== EvaluationPurpose::Calibration) {
            return 'La evaluación no tiene propósito de calibración.';
        }

        if ($evaluation->status !== EvaluationStatus::Completed) {
            return 'La evaluación no está finalizada.';
        }

        if ($evaluation->evaluator_id !== $participant->user_id) {
            return 'La evaluación no pertenece al participante.';
        }

        if ($evaluation->form_version_id !== $session->form_version_id) {
            return 'La evaluación no usa la versión congelada de la sesión.';
        }

        if ($evaluation->call_record_id !== $session->call_record_id) {
            return 'La evaluación no corresponde a la interacción de la sesión.';
        }

        if ($evaluation->employee_id !== $session->employee_id) {
            return 'La evaluación no corresponde al agente de la sesión.';
        }

        $owner = $owners[$evaluation->id] ?? null;

        if ($owner !== $participant->id) {
            return 'La evaluación está asociada a otra participación.';
        }

        return null;
    }
}
