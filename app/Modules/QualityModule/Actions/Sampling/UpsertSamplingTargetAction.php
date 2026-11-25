<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\SamplingTarget;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpsertSamplingTargetAction
{
    /**
     * @param  array<int, string>|null  $exclusions
     */
    public function execute(
        int $queueId,
        string $periodType,
        string $periodStart,
        string $periodEnd,
        ?int $targetPerAgent,
        ?int $targetTotal,
        SamplingStrategy $strategy = SamplingStrategy::Manual,
        ?array $exclusions = null,
        bool $isActive = true,
    ): SamplingTarget {
        if ($targetPerAgent === null && $targetTotal === null) {
            throw new InvalidArgumentException('Debe definir una meta por agente o una meta total.');
        }

        $queue = CallQueue::findOrFail($queueId);

        if (! $queue->is_quality_evaluable) {
            throw new InvalidArgumentException('La cola no está marcada como evaluable para calidad.');
        }

        return DB::transaction(fn (): SamplingTarget => SamplingTarget::updateOrCreate(
            [
                'queue_id' => $queue->id,
                'period_type' => $periodType,
                'period_start' => $periodStart,
            ],
            [
                'period_end' => $periodEnd,
                'target_per_agent' => $targetPerAgent,
                'target_total' => $targetTotal,
                'strategy' => $strategy,
                'exclusions' => $exclusions,
                'is_active' => $isActive,
            ],
        ));
    }
}
