<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Collection;

final class FindRecoverableEvaluationsAction
{
    /**
     * Identifica evaluaciones operativas activas que requieren intervención operacional
     * sin mutar ni liberar reservas automáticamente.
     *
     * @return Collection<int, Evaluation>
     */
    public function execute(?User $viewer = null, ?int $queueId = null, int $stalledHours = 24): Collection
    {
        $now = now();
        $stalledCutoff = $now->copy()->subHours($stalledHours);

        $evaluations = Evaluation::query()
            ->operational()
            ->with(['queue', 'employee.team', 'evaluator', 'assignedTo'])
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->when($viewer !== null, fn ($query) => $query->visibleTo($viewer))
            ->when($queueId !== null, fn ($query) => $query->where('queue_id', $queueId))
            ->orderBy('due_at')
            ->orderBy('created_at')
            ->get();

        return $evaluations
            ->map(function (Evaluation $evaluation) use ($now, $stalledCutoff): ?Evaluation {
                $reasons = [];

                if ($evaluation->due_at !== null && $evaluation->due_at->lt($now)) {
                    $reasons[] = 'overdue';
                }

                if ($evaluation->status === EvaluationStatus::Pending) {
                    $reasons[] = 'pending_start';
                }

                if ($evaluation->status === EvaluationStatus::InProgress
                    && $evaluation->updated_at !== null
                    && $evaluation->updated_at->lte($stalledCutoff)) {
                    $reasons[] = 'stalled_in_progress';
                }

                if ($evaluation->assigned_to === null) {
                    $reasons[] = 'unassigned';
                } elseif ($evaluation->assignedTo === null || ! $evaluation->assignedTo->can('quality.evaluations.evaluate')) {
                    $reasons[] = 'unavailable_assignee';
                }

                if ($reasons === []) {
                    return null;
                }

                $evaluation->setAttribute('recovery_reasons', $reasons);

                return $evaluation;
            })
            ->filter()
            ->values();
    }
}
