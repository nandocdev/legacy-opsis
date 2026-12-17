<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\CreateCalibrationSessionDTO;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Modules\QualityModule\Exceptions\CalibrationSessionExistsException;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class CreateCalibrationSessionAction
{
    public function __construct(
        private readonly QualityAccessService $access,
    ) {}

    public function execute(CreateCalibrationSessionDTO $dto): CalibrationSession
    {
        return DB::transaction(function () use ($dto) {
            $evaluation = Evaluation::with(['employee', 'queue', 'formVersion'])
                ->lockForUpdate()
                ->findOrFail($dto->source_evaluation_id);

            if ($evaluation->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new InvalidArgumentException('Solo se puede calibrar una evaluación operativa.');
            }

            if ($evaluation->status !== EvaluationStatus::Completed) {
                throw new InvalidArgumentException('La evaluación de origen debe estar completada.');
            }

            if ($evaluation->interaction_id === null && $evaluation->call_record_id !== null) {
                $evaluation->interaction_id = Interaction::firstOrCreate(
                    ['source_type' => InteractionSourceType::Acd->value, 'call_record_id' => $evaluation->call_record_id, 'manual_interaction_id' => null],
                    [
                        'agent_employee_id' => $evaluation->employee_id,
                        'queue_id' => $evaluation->queue_id,
                        'call_started_at' => $evaluation->dtcall ?? now(),
                        'call_duration_seconds' => 0,
                        'metadata_source' => 'acd',
                        'created_by_user_id' => $evaluation->evaluator_id,
                    ],
                )->id;
                $evaluation->save();
            }

            if ($evaluation->interaction_id === null || $evaluation->form_version_id === null) {
                throw new InvalidArgumentException('La evaluación no tiene interacción o formulario asociado.');
            }

            if ($evaluation->formVersion === null || ! $evaluation->formVersion->isValidForExistingEvaluations()) {
                throw new InvalidArgumentException('La versión de formulario de la evaluación no es válida como versión histórica.');
            }

            $evaluation->formVersion->freezePartialCreditPercentage();

            $creator = $this->resolveActor($dto->created_by);

            if (! $creator->hasAnyPermission(['quality.calibrations.create', 'quality.calibrations.manage'])) {
                throw new InvalidArgumentException('El creador no tiene permisos para gestionar calibraciones.');
            }

            if (! $this->access->hasGlobalScope($creator) && ! $this->access->canAccessEvaluation($creator, $evaluation)) {
                throw new InvalidArgumentException('El creador no tiene acceso a la evaluación de origen.');
            }

            $facilitator = User::find($dto->facilitator_id);

            if ($facilitator === null || ! $facilitator->hasPermissionTo('quality.calibrations.manage')) {
                throw new InvalidArgumentException('El facilitador no tiene permisos para gestionar calibraciones.');
            }

            if (! $this->access->hasGlobalScope($facilitator) && ! $this->access->canAccessEvaluation($facilitator, $evaluation)) {
                throw new InvalidArgumentException('El facilitador no tiene acceso a la evaluación de origen.');
            }

            if ($dto->scheduled_at !== null && $this->eligibleParticipantCount($dto->participants) < 2) {
                throw new InvalidArgumentException('Una calibración programada requiere al menos dos evaluadores.');
            }

            $this->assertUniqueParticipants($dto->participants);
            $this->assertParticipantsCanAccessCalibration($dto->participants);

            $exists = CalibrationSession::where('source_evaluation_id', $evaluation->id)
                ->whereNotIn('status', [
                    CalibrationSessionStatus::Completed->value,
                    CalibrationSessionStatus::Cancelled->value,
                ])
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw CalibrationSessionExistsException::forEvaluation($evaluation->id);
            }

            $status = $dto->scheduled_at !== null
                ? CalibrationSessionStatus::Scheduled
                : CalibrationSessionStatus::Draft;

            try {
                $session = CalibrationSession::create([
                    'code' => $this->generateCode(),
                    'title' => $dto->title,
                    'description' => $dto->description,
                    'type' => $dto->type,
                    'status' => $status,
                    'call_record_id' => $evaluation->call_record_id,
                    'interaction_id' => $evaluation->interaction_id,
                    'employee_id' => $evaluation->employee_id,
                    'queue_id' => $evaluation->queue_id,
                    'source_evaluation_id' => $evaluation->id,
                    'form_version_id' => $evaluation->form_version_id,
                    'facilitator_id' => $dto->facilitator_id,
                    'created_by' => $dto->created_by,
                    'scheduled_at' => $dto->scheduled_at,
                    'objective' => $dto->objective,
                    'score_threshold' => $dto->score_threshold,
                ]);
            } catch (QueryException $exception) {
                if (str_contains($exception->getMessage(), 'quality_calibration_active_source_unique')) {
                    throw CalibrationSessionExistsException::forEvaluation($evaluation->id);
                }

                throw $exception;
            }

            foreach ($dto->participants as $participant) {
                CalibrationParticipant::create([
                    'calibration_session_id' => $session->id,
                    'user_id' => $participant['user_id'],
                    'role' => CalibrationParticipantRole::from($participant['role']),
                    'status' => CalibrationParticipantStatus::Assigned,
                    'assigned_at' => now(),
                    'notes' => $participant['notes'] ?? null,
                ]);
            }

            AuditLog::log($session, 'created');

            return $session->load([
                'employee.team',
                'queue',
                'formVersion.form',
                'sourceEvaluation',
                'facilitator',
                'participants.user',
            ]);
        });
    }

    /**
     * @param  array<int, array{user_id: int, role: string, notes?: string|null}>  $participants
     */
    private function eligibleParticipantCount(array $participants): int
    {
        return collect($participants)
            ->filter(fn (array $participant) => CalibrationParticipantRole::from($participant['role'])->canEvaluate())
            ->count();
    }

    /**
     * @param  array<int, array{user_id: int, role: string, notes?: string|null}>  $participants
     */
    private function assertUniqueParticipants(array $participants): void
    {
        $userIds = collect($participants)->pluck('user_id');

        if ($userIds->duplicates()->isNotEmpty()) {
            throw new InvalidArgumentException('Un participante no puede repetirse en la sesión.');
        }
    }

    /**
     * @param  array<int, array{user_id: int, role: string, notes?: string|null}>  $participants
     */
    private function assertParticipantsCanAccessCalibration(array $participants): void
    {
        foreach ($participants as $participant) {
            $user = User::find($participant['user_id']);

            if ($user === null) {
                throw new InvalidArgumentException('El participante seleccionado no existe.');
            }

            if (! $user->hasAnyPermission(['quality.calibrations.view', 'quality.evaluations.evaluate'])) {
                throw new InvalidArgumentException("El usuario {$user->name} no está autorizado para participar en calibraciones.");
            }
        }
    }

    private function resolveActor(int $userId): User
    {
        $actor = auth()->user();

        if ($actor !== null && (int) $actor->id !== $userId) {
            throw new AuthorizationException('El creador no coincide con el usuario autenticado.');
        }

        return $actor ?? User::findOrFail($userId);
    }

    private function generateCode(): string
    {
        return 'CAL-'.now()->format('Ymd').'-'.strtoupper(substr((string) Str::ulid(), -6));
    }
}
