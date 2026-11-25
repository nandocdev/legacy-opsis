<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Commitments;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Events\CoachingCommitmentAssigned;
use App\Modules\QualityModule\Models\CoachingCommitment;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateCoachingCommitmentAction
{
    public function execute(
        CoachingSession $session,
        int $ownerId,
        int $createdBy,
        string $description,
        string $dueDate,
        ?string $improvementPlanId = null,
    ): CoachingCommitment {
        $result = DB::transaction(function () use ($session, $ownerId, $createdBy, $description, $dueDate, $improvementPlanId) {
            $locked = CoachingSession::lockForUpdate()->findOrFail($session->id);

            if (! $locked->status->isOpen()) {
                throw new InvalidArgumentException('No se pueden agregar compromisos a una sesión cerrada o cancelada.');
            }

            if ($improvementPlanId !== null) {
                $plan = ImprovementPlan::findOrFail($improvementPlanId);

                if ($plan->employee_id !== $locked->employee_id) {
                    throw new InvalidArgumentException('El plan de mejora pertenece a otro agente.');
                }
            }

            $commitment = CoachingCommitment::create([
                'coaching_session_id' => $locked->id,
                'improvement_plan_id' => $improvementPlanId,
                'description' => $description,
                'employee_id' => $locked->employee_id,
                'owner_id' => $ownerId,
                'due_date' => $dueDate,
                'status' => 'pending',
                'created_by' => $createdBy,
            ]);

            AuditLog::log($commitment, 'created');

            return $commitment->load(['session', 'employee', 'owner']);
        });

        CoachingCommitmentAssigned::dispatch($result);

        return $result;
    }
}
