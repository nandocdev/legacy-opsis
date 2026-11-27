<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Sampling;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\DTOs\RandomSelectionResult;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\Evaluation;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class ExecuteRandomSamplingAction
{
    private const MAX_REPLACEMENT_ROUNDS = 1;

    public function __construct(
        private SelectRandomInteractionsAction $selectRandom,
        private StartEvaluationAction $startEvaluation,
    ) {}

    /**
     * Selecciona interacciones aleatorias y las reserva/inicia en estado in_progress respetando concurrencia.
     *
     * Si ocurren conflictos concurrentes, ejecuta como máximo una ronda acotada de reemplazo
     * e informa explícitamente el resultado parcial y todos los intentos.
     *
     * @return array{
     *     selection: RandomSelectionResult,
     *     evaluations: Collection<int, Evaluation>,
     *     requested_count: int,
     *     started_count: int,
     *     conflict_count: int,
     *     failed_count: int,
     *     replacement_rounds: int,
     *     is_partial: bool,
     *     attempts: array<int, array{call_record_id: int, status: string, evaluation_id: ?string, reason: ?string}>
     * }
     */
    public function execute(
        int $queueId,
        int $evaluatorId,
        ?int $count = null,
        CarbonInterface|string|null $referenceDate = null,
    ): array {
        $initialSelection = $this->selectRandom->execute(
            queueId: $queueId,
            viewerId: $evaluatorId,
            count: $count,
            referenceDate: $referenceDate,
        );

        $evaluations = new Collection;
        $attempts = [];
        $conflictCount = 0;
        $failedCount = 0;
        $replacementRounds = 0;

        $this->attemptBatch(
            $initialSelection->selected,
            $evaluatorId,
            $evaluations,
            $attempts,
            $conflictCount,
            $failedCount,
        );

        $remainingNeeded = max(0, $initialSelection->requestedCount - $evaluations->count());

        if ($remainingNeeded > 0 && $conflictCount > 0) {
            for ($round = 0; $round < self::MAX_REPLACEMENT_ROUNDS && $remainingNeeded > 0; $round++) {
                $replacementRounds++;
                $replacementSelection = $this->selectRandom->execute(
                    queueId: $queueId,
                    viewerId: $evaluatorId,
                    count: $remainingNeeded,
                    referenceDate: $referenceDate,
                );

                if ($replacementSelection->selected->isEmpty()) {
                    break;
                }

                $this->attemptBatch(
                    $replacementSelection->selected,
                    $evaluatorId,
                    $evaluations,
                    $attempts,
                    $conflictCount,
                    $failedCount,
                );

                $remainingNeeded = max(0, $initialSelection->requestedCount - $evaluations->count());
            }
        }

        $startedCount = $evaluations->count();
        $isPartial = $initialSelection->requestedCount > 0 && $startedCount < $initialSelection->requestedCount;

        return [
            'selection' => $initialSelection,
            'evaluations' => $evaluations,
            'requested_count' => $initialSelection->requestedCount,
            'started_count' => $startedCount,
            'conflict_count' => $conflictCount,
            'failed_count' => $failedCount,
            'replacement_rounds' => $replacementRounds,
            'is_partial' => $isPartial,
            'attempts' => $attempts,
        ];
    }

    /**
     * @param  Collection<int, CallRecord>  $calls
     * @param  Collection<int, Evaluation>  $evaluations
     * @param  array<int, array{call_record_id: int, status: string, evaluation_id: ?string, reason: ?string}>  $attempts
     */
    private function attemptBatch(
        Collection $calls,
        int $evaluatorId,
        Collection $evaluations,
        array &$attempts,
        int &$conflictCount,
        int &$failedCount,
    ): void {
        foreach ($calls as $call) {
            try {
                $reserved = $this->startEvaluation->reserve($call->id, $evaluatorId, SamplingStrategy::Random);
                $evaluations->push($reserved->evaluation);
                $attempts[] = [
                    'call_record_id' => $call->id,
                    'status' => $reserved->reused ? 'reused' : 'started',
                    'evaluation_id' => (string) $reserved->evaluation->id,
                    'reason' => null,
                ];
            } catch (EvaluationAlreadyExistsException $exception) {
                $conflictCount++;
                $attempts[] = [
                    'call_record_id' => $call->id,
                    'status' => 'conflict',
                    'evaluation_id' => null,
                    'reason' => $exception->getMessage(),
                ];
            } catch (InvalidArgumentException $exception) {
                $failedCount++;
                $attempts[] = [
                    'call_record_id' => $call->id,
                    'status' => 'failed',
                    'evaluation_id' => null,
                    'reason' => $exception->getMessage(),
                ];
            }
        }
    }
}
