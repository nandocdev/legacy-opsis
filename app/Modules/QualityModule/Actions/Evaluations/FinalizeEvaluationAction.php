<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Events\EvaluationCreated;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\DB;

final class FinalizeEvaluationAction
{
    public function __construct(
        private readonly SaveEvaluationDraftAction $saveDraft,
    ) {}

    /**
     * @param  array<string, array{respuesta: string, comentario?: string|null, evidencia?: string|null}>  $answers
     * @param  array<int, string>  $redFlagIds
     */
    public function execute(
        Evaluation $evaluation,
        array $answers,
        array $redFlagIds = [],
        ?string $callobs = null,
        ?int $actorId = null,
    ): Evaluation {
        return DB::transaction(function () use ($evaluation, $answers, $redFlagIds, $callobs, $actorId) {
            $locked = $this->saveDraft->execute($evaluation, $answers, $redFlagIds, $callobs, true, $actorId);

            $locked->update([
                'status' => EvaluationStatus::Completed,
                'dteval' => now()->toDateString(),
                'tmeval' => now()->toTimeString(),
            ]);

            DB::afterCommit(static fn () => EvaluationCreated::dispatch($locked));

            return $locked->refresh();
        });
    }
}
