<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StartCalibrationParticipantEvaluationAction
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function execute(
        CalibrationSession $session,
        CalibrationParticipant $participant,
        int $actorId,
    ): Evaluation {
        return DB::transaction(function () use ($session, $participant, $actorId) {
            $actor = User::findOrFail($actorId);

            $lockedSession = CalibrationSession::with([
                'sourceEvaluation',
                'formVersion',
                'employee',
                'callRecord',
                'interaction',
            ])->lockForUpdate()->findOrFail($session->id);

            $lockedParticipant = CalibrationParticipant::with(['session', 'evaluation'])
                ->lockForUpdate()
                ->findOrFail($participant->id);

            if ($lockedParticipant->calibration_session_id !== $lockedSession->id) {
                throw new InvalidArgumentException('El participante no pertenece a la calibración.');
            }

            $this->authorizeStart($actor, $lockedSession, $lockedParticipant);

            if ($lockedSession->status !== CalibrationSessionStatus::InProgress) {
                throw new InvalidArgumentException('La calibración debe estar en ejecución para iniciar evaluaciones.');
            }

            if ($lockedParticipant->status === CalibrationParticipantStatus::Withdrawn) {
                throw new InvalidArgumentException('El participante está retirado de la calibración.');
            }

            if (! $lockedParticipant->role->canEvaluate()) {
                throw new InvalidArgumentException('El participante no está habilitado para evaluar.');
            }

            if ($lockedSession->formVersion === null || ! $lockedSession->formVersion->isValidForExistingEvaluations()) {
                throw new InvalidArgumentException('La versión del formulario de calibración no es válida como versión histórica.');
            }

            $lockedSession->formVersion->freezePartialCreditPercentage();

            $sourceEvaluation = $lockedSession->sourceEvaluation;

            if ($sourceEvaluation === null
                || $sourceEvaluation->evaluation_purpose !== EvaluationPurpose::Operational
                || $sourceEvaluation->status !== EvaluationStatus::Completed) {
                throw new InvalidArgumentException('La evaluación operativa de origen no es válida.');
            }

            if ($sourceEvaluation->form_version_id !== $lockedSession->form_version_id
                || $sourceEvaluation->interaction_id !== $lockedSession->interaction_id) {
                throw new InvalidArgumentException('El formulario o la interacción no coinciden con la evaluación de origen.');
            }

            if ($lockedParticipant->evaluation !== null) {
                return $this->resumeExistingEvaluation($lockedParticipant->evaluation, $lockedParticipant);
            }

            $evaluation = Evaluation::create([
                'queue_id' => $lockedSession->queue_id,
                'call_record_id' => $lockedSession->call_record_id,
                'interaction_id' => $lockedSession->interaction_id,
                'form_version_id' => $lockedSession->form_version_id,
                'evaluation_purpose' => EvaluationPurpose::Calibration,
                'employee_id' => $lockedSession->employee_id,
                'evaluator_id' => $lockedParticipant->user_id,
                'assigned_to' => $lockedParticipant->user_id,
                'dtcall' => $sourceEvaluation->dtcall,
                'tmcall' => $sourceEvaluation->tmcall,
                'dteval' => now()->toDateString(),
                'tmeval' => now()->toTimeString(),
                'status' => EvaluationStatus::InProgress,
                'has_redflag' => false,
            ]);

            $lockedParticipant->update([
                'evaluation_id' => $evaluation->id,
            ]);

            AuditLog::log($evaluation, 'created');
            AuditLog::log($lockedParticipant->withoutRelations(), 'evaluation_started');

            return $evaluation->load([
                'queue.channel',
                'employee.team',
                'formVersion.form',
                'redFlags',
                'scores',
            ]);
        });
    }

    private function authorizeStart(
        User $actor,
        CalibrationSession $session,
        CalibrationParticipant $participant,
    ): void {
        if ($participant->user_id === $actor->id) {
            return;
        }

        $canManage = $actor->hasAnyPermission([
            'quality.calibrations.create',
            'quality.calibrations.manage',
        ]) && (
            $this->access->hasGlobalScope($actor)
            || $session->facilitator_id === $actor->id
            || $this->access->canAccessEmployee($actor, $session->employee)
        );

        if (! $canManage) {
            throw new AuthorizationException('No está autorizado para iniciar esta evaluación de calibración.');
        }
    }

    private function resumeExistingEvaluation(
        Evaluation $evaluation,
        CalibrationParticipant $participant,
    ): Evaluation {
        if ($evaluation->evaluation_purpose !== EvaluationPurpose::Calibration) {
            throw new InvalidArgumentException('La evaluación asociada no es de calibración.');
        }

        if ($evaluation->evaluator_id !== $participant->user_id) {
            throw new InvalidArgumentException('La evaluación está asociada a otro evaluador.');
        }

        if ($evaluation->form_version_id !== $participant->session?->form_version_id
            && $participant->session !== null) {
            throw new InvalidArgumentException('La evaluación no usa el formulario congelado de la sesión.');
        }

        if ($evaluation->interaction_id !== $participant->session?->interaction_id) {
            throw new InvalidArgumentException('La evaluación no corresponde a la interacción de la sesión.');
        }

        if ($evaluation->employee_id !== $participant->session?->employee_id) {
            throw new InvalidArgumentException('La evaluación no corresponde al agente de la sesión.');
        }

        return $evaluation->load([
            'queue.channel',
            'employee.team',
            'formVersion.form',
            'redFlags',
            'scores',
        ]);
    }
}
