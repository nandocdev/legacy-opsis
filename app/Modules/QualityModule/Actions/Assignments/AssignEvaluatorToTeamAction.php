<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Assignments;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Enums\AssignmentStatus;
use App\Modules\QualityModule\Models\EvaluatorAssignment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class AssignEvaluatorToTeamAction
{
    public function execute(
        int $evaluatorUserId,
        int $teamId,
        string $periodStart,
        string $periodEnd,
        ?int $targetEvaluations = null,
        ?int $assignedByUserId = null,
    ): EvaluatorAssignment {
        if ($periodEnd < $periodStart) {
            throw new InvalidArgumentException('El período final debe ser posterior o igual al inicial.');
        }

        return DB::transaction(function () use ($evaluatorUserId, $teamId, $periodStart, $periodEnd, $targetEvaluations, $assignedByUserId) {
            $evaluator = User::findOrFail($evaluatorUserId);

            if (! $evaluator->hasAnyPermission(['quality.evaluations.evaluate', 'quality.evaluations.create', 'quality.access.all'])) {
                throw new InvalidArgumentException('El usuario no tiene permiso para evaluar.');
            }

            $team = Team::findOrFail($teamId);

            if (! $team->is_active) {
                throw new InvalidArgumentException('El equipo no está activo.');
            }

            return EvaluatorAssignment::updateOrCreate(
                [
                    'evaluator_user_id' => $evaluator->id,
                    'team_id' => $team->id,
                    'period_start' => $periodStart,
                ],
                [
                    'period_end' => $periodEnd,
                    'target_evaluations' => $targetEvaluations,
                    'assigned_by_user_id' => $assignedByUserId,
                    'status' => AssignmentStatus::Active->value,
                ],
            );
        });
    }
}
