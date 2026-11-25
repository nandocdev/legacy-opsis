<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\SamplingTarget;
use Carbon\CarbonInterface;

final class CalculateSamplingComplianceAction
{
    /**
     * @return array{target: int, completed: int, pending: int, compliance: int|null, strategy: string|null}
     */
    public function execute(int $queueId, CarbonInterface|string $periodStart, CarbonInterface|string $periodEnd): array
    {
        $start = $periodStart instanceof CarbonInterface ? $periodStart->toDateString() : $periodStart;
        $end = $periodEnd instanceof CarbonInterface ? $periodEnd->toDateString() : $periodEnd;

        $target = SamplingTarget::query()
            ->where('queue_id', $queueId)
            ->where('is_active', true)
            ->where('period_start', '<=', $end)
            ->where('period_end', '>=', $start)
            ->latest('period_start')
            ->first();

        $targetCount = 0;

        if ($target !== null) {
            $targetCount = $target->target_total ?? 0;

            if ($targetCount === 0 && $target->target_per_agent !== null) {
                $agents = CallRecord::query()
                    ->where('queue_id', $queueId)
                    ->whereBetween('ivr_started_at', [$start.' 00:00:00', $end.' 23:59:59'])
                    ->distinct()
                    ->count('employee_id');

                $targetCount = $target->target_per_agent * $agents;
            }
        }

        $completed = Evaluation::query()
            ->operational()
            ->where('queue_id', $queueId)
            ->where('status', EvaluationStatus::Completed->value)
            ->whereBetween('dteval', [$start, $end])
            ->count();

        return [
            'target' => $targetCount,
            'completed' => $completed,
            'pending' => max(0, $targetCount - $completed),
            'compliance' => $targetCount > 0 ? (int) round(($completed / $targetCount) * 100) : null,
            'strategy' => $target?->strategy->label(),
        ];
    }
}
