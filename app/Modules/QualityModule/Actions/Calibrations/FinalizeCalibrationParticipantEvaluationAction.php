<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Actions\Evaluations\FinalizeEvaluationAction;
use App\Modules\QualityModule\DTOs\CalibrationEvaluationSubmissionDTO;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class FinalizeCalibrationParticipantEvaluationAction
{
    public function __construct(
        private readonly FinalizeEvaluationAction $finalizeEvaluation,
        private readonly CheckCalibrationSessionSubmissionReadinessAction $readiness,
    ) {}

    /**
     * @param  array<string, array{respuesta: string, comentario?: string|null, evidencia?: string|null}>  $answers
     * @param  array<int, string>  $redFlagIds
     */
    public function execute(
        CalibrationParticipant $participant,
        int $actorId,
        array $answers,
        array $redFlagIds = [],
        ?string $callobs = null,
    ): CalibrationEvaluationSubmissionDTO {
        return DB::transaction(function () use ($participant, $actorId, $answers, $redFlagIds, $callobs) {
            $actor = User::findOrFail($actorId);

            $locked = CalibrationParticipant::with(['session', 'evaluation'])
                ->lockForUpdate()
                ->findOrFail($participant->id);

            if ($locked->user_id !== $actor->id) {
                throw new AuthorizationException('Solo el participante puede finalizar su evaluación.');
            }

            if ($locked->session?->status !== CalibrationSessionStatus::InProgress) {
                throw new InvalidArgumentException('La calibración no está en ejecución.');
            }

            if ($locked->status === CalibrationParticipantStatus::Submitted) {
                return $this->submissionAlreadyRegistered($locked);
            }

            if ($locked->status === CalibrationParticipantStatus::Withdrawn) {
                throw new InvalidArgumentException('El participante está retirado de la calibración.');
            }

            $evaluation = $this->evaluationFor($locked);

            $finalized = $this->finalizeEvaluation->execute(
                $evaluation,
                $answers,
                $redFlagIds,
                $callobs,
            );

            $locked->update([
                'status' => CalibrationParticipantStatus::Submitted,
                'submitted_at' => now(),
            ]);

            AuditLog::log($finalized, 'submitted');
            AuditLog::log($locked->withoutRelations(), 'submitted');

            $session = $locked->session;
            $readiness = $this->readiness->execute($session);

            if ($readiness['ready']) {
                AuditLog::log($session->withoutRelations(), 'ready_for_comparison');
            }

            return new CalibrationEvaluationSubmissionDTO(
                evaluation: $finalized,
                readiness: $readiness,
            );
        });
    }

    private function submissionAlreadyRegistered(CalibrationParticipant $participant): CalibrationEvaluationSubmissionDTO
    {
        $evaluation = $participant->evaluation;

        if ($evaluation === null
            || $evaluation->status !== EvaluationStatus::Completed
            || $evaluation->evaluation_purpose !== EvaluationPurpose::Calibration
            || $evaluation->evaluator_id !== $participant->user_id) {
            throw new InvalidArgumentException('La participación está entregada pero su evaluación no es válida.');
        }

        return new CalibrationEvaluationSubmissionDTO(
            evaluation: $evaluation,
            readiness: $this->readiness->execute($participant->session),
        );
    }

    private function evaluationFor(CalibrationParticipant $participant): Evaluation
    {
        $evaluation = $participant->evaluation;

        if ($evaluation === null || $participant->evaluation_id === null) {
            throw new InvalidArgumentException('La evaluación de calibración no ha sido iniciada.');
        }

        if ($evaluation->evaluation_purpose !== EvaluationPurpose::Calibration) {
            throw new InvalidArgumentException('La evaluación asociada no es de calibración.');
        }

        if ($evaluation->evaluator_id !== $participant->user_id) {
            throw new InvalidArgumentException('La evaluación no pertenece al participante.');
        }

        if ($evaluation->status !== EvaluationStatus::InProgress) {
            throw new InvalidArgumentException('La evaluación no está en un estado finalizable.');
        }

        if ($evaluation->form_version_id !== $participant->session?->form_version_id) {
            throw new InvalidArgumentException('La evaluación no usa el formulario congelado de la sesión.');
        }

        if ($evaluation->call_record_id !== $participant->session?->call_record_id) {
            throw new InvalidArgumentException('La evaluación no corresponde a la interacción de la sesión.');
        }

        if ($evaluation->employee_id !== $participant->session?->employee_id) {
            throw new InvalidArgumentException('La evaluación no corresponde al agente de la sesión.');
        }

        return $evaluation;
    }
}
