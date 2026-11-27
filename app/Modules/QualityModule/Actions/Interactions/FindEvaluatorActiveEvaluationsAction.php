<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Collection;

final class FindEvaluatorActiveEvaluationsAction
{
    /**
     * Obtiene las evaluaciones operativas en curso o pendientes iniciadas/asignadas al evaluador.
     *
     * @return Collection<int, Evaluation>
     */
    public function execute(int $evaluatorId, ?int $queueId = null): Collection
    {
        return Evaluation::query()
            ->with(['employee.team', 'queue', 'formVersion.form'])
            ->operational()
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->where(function ($query) use ($evaluatorId): void {
                $query->where('assigned_to', $evaluatorId)
                    ->orWhere(function ($sub) use ($evaluatorId): void {
                        $sub->whereNull('assigned_to')
                            ->where('evaluator_id', $evaluatorId);
                    });
            })
            ->when($queueId !== null, fn ($query) => $query->where('queue_id', $queueId))
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }
}
