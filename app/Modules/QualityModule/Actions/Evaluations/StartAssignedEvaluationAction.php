<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class StartAssignedEvaluationAction
{
    public function execute(Evaluation $evaluation, int $evaluatorId): Evaluation
    {
        return DB::transaction(function () use ($evaluation, $evaluatorId): Evaluation {
            $locked = Evaluation::withTrashed()
                ->lockForUpdate()
                ->findOrFail($evaluation->id);

            if ($locked->evaluation_purpose !== EvaluationPurpose::Operational) {
                throw new DomainException('Solo las evaluaciones operativas se inician desde este flujo.');
            }

            if ($locked->trashed() || ! $locked->status->isEditable()) {
                throw new DomainException('La evaluación no está en un estado iniciable.');
            }

            $actor = User::findOrFail($evaluatorId);
            Gate::forUser($actor)->authorize('evaluate', $locked);

            if ($locked->status === EvaluationStatus::InProgress) {
                return $locked->fresh(['queue', 'employee', 'formVersion', 'assignedTo']);
            }

            $locked->update([
                'status' => EvaluationStatus::InProgress,
                'dteval' => now()->toDateString(),
                'tmeval' => now()->toTimeString(),
                'due_at' => $locked->due_at ?? ($locked->created_at ?? now())->copy()->addDays(5),
            ]);

            AuditLog::log($locked, 'started');

            return $locked->fresh(['queue', 'employee', 'formVersion', 'assignedTo']);
        });
    }
}
