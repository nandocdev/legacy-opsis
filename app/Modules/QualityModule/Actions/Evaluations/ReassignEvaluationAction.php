<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class ReassignEvaluationAction
{
    public function __construct(
        private QualityAccessService $access,
    ) {}

    public function execute(
        Evaluation $evaluation,
        int $newAssigneeId,
        int $actorId,
        ?string $reason = null,
    ): Evaluation {
        return DB::transaction(function () use ($evaluation, $newAssigneeId, $actorId, $reason): Evaluation {
            $locked = Evaluation::withTrashed()
                ->with('employee')
                ->lockForUpdate()
                ->findOrFail($evaluation->id);

            if ($locked->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new DomainException('Las evaluaciones de calibración no se reasignan desde el flujo operacional.');
            }

            if ($locked->trashed() || ! $locked->status->isEditable()) {
                throw new DomainException('Solo se pueden reasignar evaluaciones operativas activas sin completar.');
            }

            if ($locked->feedbacks()->exists() || $locked->calibrations()->exists()) {
                throw new DomainException('No se puede reasignar una evaluación con feedback o calibración asociada.');
            }

            $actor = User::findOrFail($actorId);
            Gate::forUser($actor)->authorize('assign', $locked);

            if ($locked->assigned_to === $newAssigneeId) {
                throw new InvalidArgumentException('La evaluación ya se encuentra asignada a ese evaluador.');
            }

            $newAssignee = User::findOrFail($newAssigneeId);

            if (! $newAssignee->hasPermissionTo('quality.evaluations.evaluate')) {
                throw new InvalidArgumentException('El evaluador destinatario no tiene permiso para evaluar.');
            }

            if (! $this->userHasScopeOverEmployee($newAssignee, $locked->employee)) {
                throw new AuthorizationException('El evaluador destinatario no tiene alcance sobre el empleado evaluado.');
            }

            $previousAssigneeId = $locked->assigned_to;
            $preservedDueAt = $locked->due_at ?? ($locked->created_at ?? now())->copy()->addDays(5);

            $locked->update([
                'assigned_to' => $newAssigneeId,
                'due_at' => $preservedDueAt,
            ]);

            AuditLog::create([
                'entity_type' => $locked->getMorphClass(),
                'entity_id' => (string) $locked->getKey(),
                'action' => 'reassigned',
                'before' => [
                    'assigned_to' => $previousAssigneeId,
                    'due_at' => $preservedDueAt->toIso8601String(),
                ],
                'after' => [
                    'assigned_to' => $newAssigneeId,
                    'due_at' => $preservedDueAt->toIso8601String(),
                    'reason' => $reason,
                ],
                'user_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_email' => $actor->email,
            ]);

            return $locked->fresh(['queue', 'employee', 'evaluator', 'assignedTo']);
        });
    }

    private function userHasScopeOverEmployee(User $user, ?Employee $employee): bool
    {
        if ($this->access->hasGlobalScope($user)) {
            return true;
        }

        $hasLinkage = $this->access->teamIdsFor($user)->isNotEmpty()
            || Employee::where('user_id', $user->id)->exists();

        if (! $hasLinkage) {
            return true;
        }

        return $this->access->canAccessEmployee($user, $employee);
    }
}
