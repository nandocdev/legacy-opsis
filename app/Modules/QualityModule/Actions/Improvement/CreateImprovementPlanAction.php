<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\DTOs\CreateImprovementPlanDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Events\ImprovementPlanCreated;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\ImprovementPlan;
use App\Modules\QualityModule\Models\ImprovementPlanAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CreateImprovementPlanAction
{
    public function execute(CreateImprovementPlanDTO $dto): ImprovementPlan
    {
        $result = DB::transaction(function () use ($dto) {
            $actor = $this->resolveActor($dto->created_by);
            $employee = Employee::findOrFail($dto->employee_id);

            Gate::forUser($actor)->authorize('create', [ImprovementPlan::class, $employee]);

            $evaluations = Evaluation::query()
                ->visibleTo($actor)
                ->whereIn('id', $dto->evaluationIds)
                ->where('evaluation_purpose', EvaluationPurpose::Operational->value)
                ->get();

            if ($evaluations->count() !== count(array_unique($dto->evaluationIds))) {
                throw new InvalidArgumentException('El plan solo puede asociar evaluaciones operativas autorizadas.');
            }
            $sessions = CoachingSession::whereIn('id', $dto->coachingSessionIds)->get();

            foreach ($evaluations as $evaluation) {
                if ($evaluation->employee_id !== $dto->employee_id) {
                    throw new InvalidArgumentException('Una evaluación relacionada pertenece a otro agente.');
                }
            }

            foreach ($sessions as $session) {
                Gate::forUser($actor)->authorize('view', $session);

                if ($session->employee_id !== $dto->employee_id) {
                    throw new InvalidArgumentException('Una sesión relacionada pertenece a otro agente.');
                }
            }

            $plan = ImprovementPlan::create([
                'employee_id' => $dto->employee_id,
                'owner_id' => $dto->owner_id,
                'title' => $dto->title,
                'problem' => $dto->problem,
                'objective' => $dto->objective,
                'indicator' => $dto->indicator,
                'initial_value' => $dto->initial_value,
                'target_value' => $dto->target_value,
                'status' => ImprovementPlanStatus::Draft,
                'start_date' => $dto->start_date,
                'due_date' => $dto->due_date,
                'created_by' => $dto->created_by,
            ]);

            $plan->evaluations()->sync($evaluations->pluck('id'));
            $plan->sessions()->sync($sessions->pluck('id'));

            foreach ($dto->actions as $action) {
                ImprovementPlanAction::create([
                    'improvement_plan_id' => $plan->id,
                    'description' => $action['description'],
                    'owner_id' => $action['owner_id'],
                    'due_date' => $action['due_date'] ?? null,
                    'status' => 'pending',
                    'notes' => $action['notes'] ?? null,
                ]);
            }

            AuditLog::log($plan, 'created');

            return $plan->load(['employee', 'owner', 'evaluations', 'sessions', 'actions']);
        });

        ImprovementPlanCreated::dispatch($result);

        return $result;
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
