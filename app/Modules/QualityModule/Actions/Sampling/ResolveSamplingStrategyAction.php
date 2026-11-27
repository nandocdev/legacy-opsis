<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\DTOs\SamplingResolution;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ResolveSamplingStrategyAction
{
    public function execute(int $queueId, CarbonInterface|string|null $referenceDate = null): SamplingResolution
    {
        $ref = match (true) {
            $referenceDate instanceof CarbonInterface => CarbonImmutable::instance($referenceDate),
            is_string($referenceDate) && $referenceDate !== '' => CarbonImmutable::parse($referenceDate),
            default => CarbonImmutable::now(),
        };

        $refDate = $ref->toDateString();
        $defaultStart = $ref->startOfMonth()->toDateString();
        $defaultEnd = $ref->endOfMonth()->toDateString();

        $configuration = QueueConfiguration::with('formVersion')
            ->where('queue_id', $queueId)
            ->first();

        if ($configuration === null) {
            return new SamplingResolution(
                queueId: $queueId,
                configuration: null,
                target: null,
                strategy: null,
                isValid: false,
                isSupported: false,
                isContradictory: false,
                reason: 'no_configuration',
                periodStart: $defaultStart,
                periodEnd: $defaultEnd,
            );
        }

        if (! $configuration->is_active) {
            return new SamplingResolution(
                queueId: $queueId,
                configuration: $configuration,
                target: null,
                strategy: $configuration->sampling_strategy,
                isValid: false,
                isSupported: false,
                isContradictory: false,
                reason: 'inactive_configuration',
                periodStart: $defaultStart,
                periodEnd: $defaultEnd,
            );
        }

        if ($configuration->valid_from !== null && $configuration->valid_from->toDateString() > $refDate) {
            return new SamplingResolution(
                queueId: $queueId,
                configuration: $configuration,
                target: null,
                strategy: $configuration->sampling_strategy,
                isValid: false,
                isSupported: false,
                isContradictory: false,
                reason: 'future_configuration',
                periodStart: $defaultStart,
                periodEnd: $defaultEnd,
            );
        }

        if ($configuration->valid_to !== null && $configuration->valid_to->toDateString() < $refDate) {
            return new SamplingResolution(
                queueId: $queueId,
                configuration: $configuration,
                target: null,
                strategy: $configuration->sampling_strategy,
                isValid: false,
                isSupported: false,
                isContradictory: false,
                reason: 'expired_configuration',
                periodStart: $defaultStart,
                periodEnd: $defaultEnd,
            );
        }

        $formVersion = $configuration->formVersion;

        if ($formVersion === null || ! $formVersion->isAvailableForNewEvaluations()) {
            return new SamplingResolution(
                queueId: $queueId,
                configuration: $configuration,
                target: null,
                strategy: $configuration->sampling_strategy,
                isValid: false,
                isSupported: false,
                isContradictory: false,
                reason: 'form_not_available',
                periodStart: $defaultStart,
                periodEnd: $defaultEnd,
            );
        }

        $activeTargets = SamplingTarget::query()
            ->where('queue_id', $queueId)
            ->where('is_active', true)
            ->where('period_start', '<=', $refDate)
            ->where('period_end', '>=', $refDate)
            ->orderByDesc('period_start')
            ->get();

        if ($activeTargets->count() > 1) {
            $distinctStrategies = $activeTargets
                ->map(fn (SamplingTarget $item): string => $item->strategy->value)
                ->unique();

            if ($distinctStrategies->count() > 1) {
                return new SamplingResolution(
                    queueId: $queueId,
                    configuration: $configuration,
                    target: $activeTargets->first(),
                    strategy: null,
                    isValid: false,
                    isSupported: false,
                    isContradictory: true,
                    reason: 'contradictory_configuration',
                    periodStart: $defaultStart,
                    periodEnd: $defaultEnd,
                );
            }
        }

        $target = $activeTargets->first();
        $configStrategy = $configuration->sampling_strategy;
        $targetStrategy = $target?->strategy;

        if ($targetStrategy !== null && $configStrategy !== null && $targetStrategy !== $configStrategy) {
            return new SamplingResolution(
                queueId: $queueId,
                configuration: $configuration,
                target: $target,
                strategy: null,
                isValid: false,
                isSupported: false,
                isContradictory: true,
                reason: 'contradictory_configuration',
                periodStart: $target->period_start->toDateString(),
                periodEnd: $target->period_end->toDateString(),
            );
        }

        $strategy = $targetStrategy ?? $configStrategy ?? SamplingStrategy::Manual;
        $periodStart = $target?->period_start->toDateString() ?? $defaultStart;
        $periodEnd = $target?->period_end->toDateString() ?? $defaultEnd;
        $targetCount = $this->resolveTargetCount($queueId, $target, $periodStart, $periodEnd);

        if (! $strategy->isSupported()) {
            return new SamplingResolution(
                queueId: $queueId,
                configuration: $configuration,
                target: $target,
                strategy: $strategy,
                isValid: true,
                isSupported: false,
                isContradictory: false,
                reason: 'unsupported_strategy',
                periodStart: $periodStart,
                periodEnd: $periodEnd,
                targetCount: $targetCount,
                targetPerAgent: $target?->target_per_agent,
                targetTotal: $target?->target_total,
            );
        }

        return new SamplingResolution(
            queueId: $queueId,
            configuration: $configuration,
            target: $target,
            strategy: $strategy,
            isValid: true,
            isSupported: true,
            isContradictory: false,
            reason: 'ok',
            periodStart: $periodStart,
            periodEnd: $periodEnd,
            targetCount: $targetCount,
            targetPerAgent: $target?->target_per_agent,
            targetTotal: $target?->target_total,
        );
    }

    private function resolveTargetCount(
        int $queueId,
        ?SamplingTarget $target,
        string $periodStart,
        string $periodEnd,
    ): int {
        if ($target === null) {
            return 0;
        }

        $targetCount = $target->target_total ?? 0;

        if ($targetCount === 0 && $target->target_per_agent !== null) {
            $agents = CallRecord::query()
                ->where('queue_id', $queueId)
                ->whereNotNull('employee_id')
                ->whereBetween('ivr_started_at', [$periodStart.' 00:00:00', $periodEnd.' 23:59:59'])
                ->distinct()
                ->count('employee_id');

            $targetCount = $target->target_per_agent * $agents;
        }

        return $targetCount;
    }
}
