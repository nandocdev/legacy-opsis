<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Models\ImprovementPlanAction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateImprovementActionStatusAction
{
    public function execute(
        ImprovementPlanAction $action,
        CommitmentStatus $status,
        int $userId,
        ?string $notes = null,
    ): ImprovementPlanAction {
        return DB::transaction(function () use ($action, $status, $notes) {
            $locked = ImprovementPlanAction::with('plan')->lockForUpdate()->findOrFail($action->id);

            if ($locked->plan !== null && ! $locked->plan->status->isOpen()) {
                throw new InvalidArgumentException('No se pueden modificar acciones de un plan cerrado o cancelado.');
            }

            if (! $locked->status->canTransitionTo($status)) {
                throw new InvalidArgumentException('Transición de estado no permitida para la acción.');
            }

            if ($status === CommitmentStatus::Completed && blank($notes) && blank($locked->notes)) {
                throw new InvalidArgumentException('Debe registrar una nota para completar la acción.');
            }

            $locked->update([
                'status' => $status,
                'completed_at' => $status === CommitmentStatus::Completed ? now() : $locked->completed_at,
                'notes' => $notes ?? $locked->notes,
            ]);

            AuditLog::log($locked, 'status_changed');

            return $locked->refresh();
        });
    }
}
