<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\DTOs\RandomSelectionResult;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\Evaluation;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class SelectRandomInteractionsAction
{
    public function __construct(
        private ResolveSamplingStrategyAction $resolveStrategy,
        private FindEligibleCallRecordsAction $findEligible,
    ) {}

    /**
     * Selecciona interacciones elegibles de forma aleatoria imparcial mediante muestreo Fisher-Yates sobre IDs.
     *
     * @param  null|callable(int, int): int  $randomIndexPicker
     */
    public function execute(
        int $queueId,
        int|string|null $viewerId = null,
        ?int $count = null,
        CarbonInterface|string|null $referenceDate = null,
        ?callable $randomIndexPicker = null,
    ): RandomSelectionResult {
        if ($count !== null && $count <= 0) {
            throw new InvalidArgumentException('La cantidad a seleccionar debe ser mayor a cero.');
        }

        $resolution = $this->resolveStrategy->execute($queueId, $referenceDate);

        if ($resolution->isContradictory) {
            throw new InvalidArgumentException('La configuración de muestreo de la cola es contradictoria.');
        }

        if (! $resolution->isValid) {
            throw new InvalidArgumentException('La cola no tiene una configuración de muestreo vigente.');
        }

        if (! $resolution->isSupported) {
            throw new InvalidArgumentException(
                "La estrategia de muestreo '{$resolution->strategy?->label()}' no está disponible.",
            );
        }

        if ($resolution->strategy !== SamplingStrategy::Random) {
            throw new InvalidArgumentException(
                "La cola utiliza estrategia '{$resolution->strategy?->label()}' y no admite muestreo aleatorio.",
            );
        }

        $completed = Evaluation::query()
            ->operational()
            ->where('queue_id', $queueId)
            ->where('status', EvaluationStatus::Completed->value)
            ->whereBetween('dteval', [$resolution->periodStart, $resolution->periodEnd])
            ->count();

        $inProgress = Evaluation::query()
            ->operational()
            ->where('queue_id', $queueId)
            ->whereIn('status', [EvaluationStatus::Pending->value, EvaluationStatus::InProgress->value])
            ->whereBetween('dteval', [$resolution->periodStart, $resolution->periodEnd])
            ->count();

        $hasTarget = $resolution->target !== null && $resolution->targetCount > 0;
        $pendingToStart = $hasTarget
            ? max(0, $resolution->targetCount - $completed - $inProgress)
            : ($count ?? 0);

        $requestedCount = $hasTarget
            ? ($count !== null ? min($count, $pendingToStart) : $pendingToStart)
            : ($count ?? 0);

        $eligibleIds = $this->findEligible->buildQuery([
            'queue_id' => $queueId,
            'date_from' => $resolution->periodStart,
            'date_to' => $resolution->periodEnd,
        ], $viewerId)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $availableCount = count($eligibleIds);
        $selectCount = min($requestedCount, $availableCount);

        if ($selectCount <= 0) {
            return new RandomSelectionResult(
                resolution: $resolution,
                selected: new Collection,
                requestedCount: $requestedCount,
                pendingToStart: $pendingToStart,
                availableCount: $availableCount,
            );
        }

        $picker = $randomIndexPicker ?? static fn (int $min, int $max): int => random_int($min, $max);
        $selectedIds = $this->sampleIds($eligibleIds, $selectCount, $picker);

        $recordsById = CallRecord::query()
            ->with(['employee.team', 'queue.channel', 'caseSubtype'])
            ->whereIn('id', $selectedIds)
            ->get()
            ->keyBy('id');

        $selected = collect($selectedIds)
            ->map(fn (int $id): ?CallRecord => $recordsById->get($id))
            ->filter()
            ->values();

        return new RandomSelectionResult(
            resolution: $resolution,
            selected: $selected,
            requestedCount: $requestedCount,
            pendingToStart: $pendingToStart,
            availableCount: $availableCount,
        );
    }

    /**
     * @param  array<int, int>  $ids
     * @param  callable(int, int): int  $picker
     * @return array<int, int>
     */
    private function sampleIds(array $ids, int $sampleSize, callable $picker): array
    {
        $total = count($ids);

        for ($i = 0; $i < $sampleSize; $i++) {
            $j = $picker($i, $total - 1);
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }

        return array_slice($ids, 0, $sampleSize);
    }
}
