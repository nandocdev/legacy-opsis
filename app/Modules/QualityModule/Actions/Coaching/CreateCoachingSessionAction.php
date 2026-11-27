<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Exceptions\CoachingSessionExistsException;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CreateCoachingSessionAction
{
    public function execute(CreateCoachingSessionDTO $dto): CoachingSession
    {
        return DB::transaction(function () use ($dto) {
            $actor = $this->resolveActor($dto->created_by);

            $evaluation = Evaluation::query()
                ->visibleTo($actor)
                ->with(['employee', 'scores', 'redFlags'])
                ->findOrFail($dto->evaluation_id);

            Gate::forUser($actor)->authorize('create', [CoachingSession::class, $evaluation]);

            if ($evaluation->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new InvalidArgumentException('El coaching solo aplica a evaluaciones operativas.');
            }

            if ($evaluation->status !== EvaluationStatus::Completed) {
                throw new InvalidArgumentException('Solo se puede crear coaching desde una evaluación completada.');
            }

            if ($evaluation->employee === null) {
                throw new InvalidArgumentException('La evaluación no tiene un empleado asociado.');
            }

            $exists = CoachingSession::where('evaluation_id', $evaluation->id)
                ->whereNotIn('status', [CoachingStatus::Cancelled->value, CoachingStatus::Closed->value])
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw CoachingSessionExistsException::forEvaluation($evaluation->id);
            }

            $status = $dto->scheduled_at !== null ? CoachingStatus::Scheduled : CoachingStatus::Pending;

            try {
                $session = CoachingSession::create([
                    'evaluation_id' => $evaluation->id,
                    'employee_id' => $evaluation->employee_id,
                    'owner_id' => $dto->owner_id,
                    'status' => $status,
                    'scheduled_at' => $dto->scheduled_at,
                    'follow_up_at' => $dto->follow_up_at,
                    'strengths' => $dto->strengths,
                    'opportunities' => $dto->opportunities,
                    'supervisor_notes' => $dto->supervisor_notes,
                    'agreements' => $dto->agreements,
                    'created_by' => $dto->created_by,
                ]);
            } catch (QueryException $exception) {
                if (str_contains($exception->getMessage(), 'quality_coaching_active_evaluation_unique')) {
                    throw CoachingSessionExistsException::forEvaluation($evaluation->id);
                }

                throw $exception;
            }

            $validScores = $evaluation->scores->pluck('id')->all();

            foreach ($dto->evaluationScoreIds as $scoreId) {
                if (! in_array($scoreId, $validScores, true)) {
                    throw new InvalidArgumentException('El criterio seleccionado no pertenece a la evaluación.');
                }
            }

            $validRedFlags = $evaluation->redFlags->pluck('red_flag_criteria_id')->all();

            foreach ($dto->redFlagIds as $redFlagId) {
                if (! in_array($redFlagId, $validRedFlags, true)) {
                    throw new InvalidArgumentException('El hallazgo seleccionado no pertenece a la evaluación.');
                }
            }

            $session->criteria()->sync($dto->evaluationScoreIds);
            $session->redFlags()->sync($dto->redFlagIds);

            $evaluation->update([
                'feedback_status' => $status === CoachingStatus::Scheduled
                    ? FeedbackStatus::Scheduled
                    : FeedbackStatus::Pending,
            ]);

            AuditLog::log($session, 'created');

            return $session->load(['evaluation', 'employee', 'owner', 'criteria', 'redFlags']);
        });
    }

    private function resolveActor(int $userId): User
    {
        $actor = auth()->user();

        if ($actor !== null && (int) $actor->id !== $userId) {
            throw new AuthorizationException('El creador no coincide con el usuario autenticado.');
        }

        return $actor ?? User::findOrFail($userId);
    }
}
