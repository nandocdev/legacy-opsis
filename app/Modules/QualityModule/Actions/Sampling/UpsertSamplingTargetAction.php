<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpsertSamplingTargetAction
{
    public function __construct(
        private NormalizeSamplingExclusionsAction $normalizeExclusions,
    ) {}

    /**
     * @param  array<string, mixed>|array<int, string>|null  $exclusions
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
        ?User $actor = null,
    ): SamplingTarget {
        if (! $strategy->isSupported()) {
            throw new InvalidArgumentException("La estrategia '{$strategy->label()}' aún no está disponible para metas de muestreo.");
        }

        if ($periodEnd < $periodStart) {
            throw new InvalidArgumentException('La fecha fin del período debe ser posterior o igual a la fecha de inicio.');
        }

        if (($targetPerAgent !== null && $targetPerAgent < 0) || ($targetTotal !== null && $targetTotal < 0)) {
            throw new InvalidArgumentException('Las metas de muestreo no pueden ser negativas.');
        }

        if ($targetPerAgent === null && $targetTotal === null) {
            throw new InvalidArgumentException('Debe definir una meta por agente o una meta total.');
        }

        $normalizedExclusions = $this->normalizeExclusions->execute($exclusions, $actor);

        $queue = CallQueue::findOrFail($queueId);

        if (! $queue->is_quality_evaluable) {
            throw new InvalidArgumentException('La cola no está marcada como evaluable para calidad.');
        }

        return DB::transaction(function () use (
            $queue,
            $periodType,
            $periodStart,
            $periodEnd,
            $targetPerAgent,
            $targetTotal,
            $strategy,
            $normalizedExclusions,
            $isActive,
        ): SamplingTarget {
            if ($isActive) {
                $config = QueueConfiguration::where('queue_id', $queue->id)->first();

                if ($config !== null && $config->is_active && $config->sampling_strategy !== $strategy) {
                    throw new InvalidArgumentException('La estrategia de la meta contradice la estrategia activa configurada en la cola.');
                }

                $overlappingConflict = SamplingTarget::query()
                    ->where('queue_id', $queue->id)
                    ->where('is_active', true)
                    ->where('period_start', '<=', $periodEnd)
                    ->where('period_end', '>=', $periodStart)
                    ->where(function ($query) use ($periodType, $periodStart): void {
                        $query->where('period_type', '!=', $periodType)
                            ->orWhere('period_start', '!=', $periodStart);
                    })
                    ->where('strategy', '!=', $strategy->value)
                    ->exists();

                if ($overlappingConflict) {
                    throw new InvalidArgumentException('Existe otra meta activa solapada en el período con una estrategia distinta.');
                }
            }

            return SamplingTarget::updateOrCreate(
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
                    'exclusions' => $normalizedExclusions,
                    'is_active' => $isActive,
                ],
            );
        });
    }
}
