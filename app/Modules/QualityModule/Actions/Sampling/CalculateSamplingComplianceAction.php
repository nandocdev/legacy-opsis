<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\SamplingMode;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use Carbon\CarbonInterface;

final class CalculateSamplingComplianceAction
{
    public function __construct(
        private FindEligibleCallRecordsAction $findEligible,
    ) {}

    /**
     * Calcula la contabilidad de muestreo para una cola y período.
     *
     * - pending / pending_to_complete: max(0, target - completed)
     * - pending_to_start: max(0, target - completed - in_progress)
     * - overcompliance: max(0, completed - target)
     *
     * @return array{
     *     target: int,
     *     completed: int,
     *     in_progress: int,
     *     pending: int,
     *     pending_to_complete: int,
     *     pending_to_start: int,
     *     overcompliance: int,
     *     available: int|null,
     *     compliance: int|null,
     *     strategy: string|null,
     *     strategy_value: string|null,
     *     is_supported: bool,
     *     is_contradictory: bool,
     *     sampling_mode: string,
     *     sampling_mode_label: string,
     *     is_declared: bool
     * }
     */
    public function execute(
        int $queueId,
        CarbonInterface|string $periodStart,
        CarbonInterface|string $periodEnd,
        int|string|null $viewerId = null,
    ): array {
        $start = $periodStart instanceof CarbonInterface ? $periodStart->toDateString() : $periodStart;
        $end = $periodEnd instanceof CarbonInterface ? $periodEnd->toDateString() : $periodEnd;

        $configuration = QueueConfiguration::where('queue_id', $queueId)->first();
        $mode = $configuration?->sampling_mode ?? SamplingMode::Acd;

        $activeTargets = SamplingTarget::query()
            ->where('queue_id', $queueId)
            ->where('is_active', true)
            ->where('period_start', '<=', $end)
            ->where('period_end', '>=', $start)
            ->latest('period_start')
            ->get();

        $target = $activeTargets->first();

        $isContradictory = false;
        if ($activeTargets->count() > 1 && $activeTargets->map(fn (SamplingTarget $t) => $t->strategy->value)->unique()->count() > 1) {
            $isContradictory = true;
        }
        if ($target !== null && $configuration !== null && $configuration->sampling_strategy !== null && $target->strategy !== $configuration->sampling_strategy) {
            $isContradictory = true;
        }

        $targetCount = 0;

        if ($target !== null) {
            $targetCount = $target->target_total ?? 0;

            if ($targetCount === 0 && $target->target_per_agent !== null) {
                $agents = CallRecord::query()
                    ->where('queue_id', $queueId)
                    ->whereNotNull('employee_id')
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

        $inProgress = Evaluation::query()
            ->operational()
            ->where('queue_id', $queueId)
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->whereBetween('dteval', [$start, $end])
            ->count();

        $available = $mode === SamplingMode::Manual
            ? null
            : $this->findEligible->buildQuery([
                'queue_id' => $queueId,
                'date_from' => $start,
                'date_to' => $end,
            ], $viewerId)->count();

        $pendingToComplete = max(0, $targetCount - $completed);
        $pendingToStart = max(0, $targetCount - $completed - $inProgress);
        $overcompliance = max(0, $completed - $targetCount);

        $effectiveStrategy = $mode === SamplingMode::Manual || $isContradictory
            ? null
            : ($target?->strategy ?? $configuration?->sampling_strategy);

        return [
            'target' => $targetCount,
            'completed' => $completed,
            'in_progress' => $inProgress,
            'pending' => $pendingToComplete,
            'pending_to_complete' => $pendingToComplete,
            'pending_to_start' => $pendingToStart,
            'overcompliance' => $overcompliance,
            'available' => $available,
            'compliance' => $targetCount > 0 ? (int) round(($completed / $targetCount) * 100) : null,
            'strategy' => $effectiveStrategy?->label(),
            'strategy_value' => $effectiveStrategy?->value,
            'is_supported' => $mode === SamplingMode::Manual || (! $isContradictory && ($effectiveStrategy?->isSupported() ?? false)),
            'is_contradictory' => $isContradictory,
            'sampling_mode' => $mode->value,
            'sampling_mode_label' => $mode->label(),
            'is_declared' => $mode === SamplingMode::Manual,
        ];
    }
}
