<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Intelligence;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\DTOs\Intelligence\RecurringPatternDTO;
use App\Modules\QualityModule\Models\EvaluationRedFlag;
use App\Modules\QualityModule\Models\EvaluationScore;
use Illuminate\Support\Collection;

final class DetectRecurringFindingsAction
{
    public function __construct(
        private BuildAnalyticalBaseQueryAction $baseQuery,
    ) {}

    /**
     * @return array{
     *     total_evaluations: int,
     *     by_criterion: Collection<int, RecurringPatternDTO>,
     *     by_red_flag: Collection<int, RecurringPatternDTO>,
     *     by_agent: Collection<int, RecurringPatternDTO>,
     *     by_team: Collection<int, RecurringPatternDTO>,
     *     by_queue: Collection<int, RecurringPatternDTO>
     * }
     */
    public function execute(AnalyticalContextDTO $context, ?User $viewer = null): array
    {
        $resolvedViewer = $viewer ?? ($context->viewerId !== null ? User::find($context->viewerId) : null);
        $base = $this->baseQuery->execute($context, $context->periodStart, $context->periodEnd, $resolvedViewer);

        $evalRows = (clone $base)->get(['id', 'queue_id', 'employee_id', 'has_redflag']);
        $evaluationIds = $evalRows->pluck('id');
        $totalEvaluations = $evalRows->count();

        if ($totalEvaluations === 0) {
            return [
                'total_evaluations' => 0,
                'by_criterion' => collect(),
                'by_red_flag' => collect(),
                'by_agent' => collect(),
                'by_team' => collect(),
                'by_queue' => collect(),
            ];
        }

        return [
            'total_evaluations' => $totalEvaluations,
            'by_criterion' => $this->detectByCriterion($evaluationIds, $evalRows, $context->minSampleSize),
            'by_red_flag' => $this->detectByRedFlag($evaluationIds, $evalRows, $totalEvaluations, $context->minSampleSize),
            'by_agent' => $this->detectByAgent($evalRows, $evaluationIds, $context->minSampleSize),
            'by_team' => $this->detectByTeam($evalRows, $evaluationIds, $context->minSampleSize),
            'by_queue' => $this->detectByQueue($evalRows, $evaluationIds, $context->minSampleSize),
        ];
    }

    private function detectByCriterion(Collection $evaluationIds, Collection $evalRows, int $minSample): Collection
    {
        $evalEmployeeMap = $evalRows->pluck('employee_id', 'id');

        $applicableCounts = EvaluationScore::query()
            ->join('quality_criteria_versions as cv', 'cv.id', '=', 'quality_evaluation_scores.criteria_version_id')
            ->whereIn('quality_evaluation_scores.evaluation_id', $evaluationIds)
            ->where('quality_evaluation_scores.es_aplicable', true)
            ->selectRaw('cv.criteria_id, max(quality_evaluation_scores.criterio_text) as label, count(distinct quality_evaluation_scores.evaluation_id) as applicable_count')
            ->groupBy('cv.criteria_id')
            ->get()
            ->keyBy('criteria_id');

        $failedRows = EvaluationScore::query()
            ->join('quality_criteria_versions as cv', 'cv.id', '=', 'quality_evaluation_scores.criteria_version_id')
            ->whereIn('quality_evaluation_scores.evaluation_id', $evaluationIds)
            ->where('quality_evaluation_scores.es_aplicable', true)
            ->whereIn('quality_evaluation_scores.respuesta', ['no_cumple', 'parcial'])
            ->get(['cv.criteria_id', 'quality_evaluation_scores.evaluation_id', 'quality_evaluation_scores.criterio_text']);

        return $failedRows
            ->groupBy('criteria_id')
            ->map(function (Collection $items, $criteriaId) use ($applicableCounts, $evalEmployeeMap, $minSample): RecurringPatternDTO {
                $distinctEvalIds = $items->pluck('evaluation_id')->unique()->values();
                $occurrences = $distinctEvalIds->count();
                $applicable = $applicableCounts->get($criteriaId);
                $denominator = (int) ($applicable->applicable_count ?? $occurrences);
                $affectedAgents = $distinctEvalIds->map(fn ($id) => $evalEmployeeMap->get($id))->filter()->unique()->count();
                $meetsMin = $denominator >= $minSample;

                return new RecurringPatternDTO(
                    patternType: 'criterion_failure',
                    entityId: (string) $criteriaId,
                    label: (string) ($applicable->label ?? $items->first()?->criterio_text ?? 'Criterio'),
                    occurrences: $occurrences,
                    denominator: $denominator,
                    rate: $denominator > 0 ? round(($occurrences / $denominator) * 100, 1) : 0.0,
                    affectedAgents: $affectedAgents,
                    meetsMinSample: $meetsMin,
                    limitations: $meetsMin ? [] : ['insufficient_sample'],
                    evidenceEvaluationIds: $distinctEvalIds->take(10)->map(fn ($id): string => (string) $id)->all(),
                );
            })
            ->sortByDesc('occurrences')
            ->values();
    }

    private function detectByRedFlag(
        Collection $evaluationIds,
        Collection $evalRows,
        int $totalEvaluations,
        int $minSample,
    ): Collection {
        $evalEmployeeMap = $evalRows->pluck('employee_id', 'id');

        $rows = EvaluationRedFlag::query()
            ->with('redFlagCriteria')
            ->whereIn('evaluation_id', $evaluationIds)
            ->get();

        return $rows
            ->groupBy('red_flag_criteria_id')
            ->map(function (Collection $items, $redFlagId) use ($evalEmployeeMap, $totalEvaluations, $minSample): RecurringPatternDTO {
                $distinctEvalIds = $items->pluck('evaluation_id')->unique()->values();
                $occurrences = $distinctEvalIds->count();
                $affectedAgents = $distinctEvalIds->map(fn ($id) => $evalEmployeeMap->get($id))->filter()->unique()->count();
                $meetsMin = $totalEvaluations >= $minSample;

                return new RecurringPatternDTO(
                    patternType: 'red_flag',
                    entityId: (string) $redFlagId,
                    label: (string) ($items->first()?->redFlagCriteria?->criterio_text ?? 'Hallazgo crítico'),
                    occurrences: $occurrences,
                    denominator: $totalEvaluations,
                    rate: $totalEvaluations > 0 ? round(($occurrences / $totalEvaluations) * 100, 1) : 0.0,
                    affectedAgents: $affectedAgents,
                    meetsMinSample: $meetsMin,
                    limitations: $meetsMin ? [] : ['insufficient_sample'],
                    evidenceEvaluationIds: $distinctEvalIds->take(10)->map(fn ($id): string => (string) $id)->all(),
                );
            })
            ->sortByDesc('occurrences')
            ->values();
    }

    private function detectByAgent(Collection $evalRows, Collection $evaluationIds, int $minSample): Collection
    {
        $failedEvalIds = $this->failedEvaluationIdSet($evaluationIds);
        $employees = Employee::whereIn('id', $evalRows->pluck('employee_id')->filter()->unique())
            ->get(['id', 'first_name', 'last_name'])
            ->keyBy('id');

        return $evalRows
            ->groupBy('employee_id')
            ->map(function (Collection $items, $employeeId) use ($failedEvalIds, $employees, $minSample): ?RecurringPatternDTO {
                $withFinding = $items->filter(fn ($e): bool => (bool) $e->has_redflag || $failedEvalIds->has($e->id));
                $occurrences = $withFinding->count();

                if ($occurrences < 2) {
                    return null;
                }

                $denominator = $items->count();
                $meetsMin = $denominator >= $minSample;
                $emp = $employees->get($employeeId);

                return new RecurringPatternDTO(
                    patternType: 'agent_recurrence',
                    entityId: (int) $employeeId,
                    label: $emp ? trim("{$emp->first_name} {$emp->last_name}") : "Agente #{$employeeId}",
                    occurrences: $occurrences,
                    denominator: $denominator,
                    rate: $denominator > 0 ? round(($occurrences / $denominator) * 100, 1) : 0.0,
                    affectedAgents: 1,
                    meetsMinSample: $meetsMin,
                    limitations: $meetsMin ? [] : ['insufficient_sample'],
                    evidenceEvaluationIds: $withFinding->pluck('id')->take(10)->map(fn ($id): string => (string) $id)->all(),
                );
            })
            ->filter()
            ->sortByDesc('occurrences')
            ->values();
    }

    private function detectByTeam(Collection $evalRows, Collection $evaluationIds, int $minSample): Collection
    {
        $failedEvalIds = $this->failedEvaluationIdSet($evaluationIds);
        $empTeams = Employee::whereIn('id', $evalRows->pluck('employee_id')->filter()->unique())
            ->pluck('team_id', 'id');
        $teamNames = Team::whereIn('id', $empTeams->filter()->unique())->pluck('name', 'id');

        return $evalRows
            ->groupBy(fn ($e) => $empTeams->get($e->employee_id) ?? 'none')
            ->map(function (Collection $items, $teamKey) use ($failedEvalIds, $teamNames, $minSample): ?RecurringPatternDTO {
                $withFinding = $items->filter(fn ($e): bool => (bool) $e->has_redflag || $failedEvalIds->has($e->id));
                $occurrences = $withFinding->count();

                if ($occurrences === 0) {
                    return null;
                }

                $denominator = $items->count();
                $meetsMin = $denominator >= $minSample;

                return new RecurringPatternDTO(
                    patternType: 'team_concentration',
                    entityId: $teamKey === 'none' ? null : (int) $teamKey,
                    label: $teamKey === 'none' ? 'Sin equipo' : (string) ($teamNames[$teamKey] ?? '—'),
                    occurrences: $occurrences,
                    denominator: $denominator,
                    rate: $denominator > 0 ? round(($occurrences / $denominator) * 100, 1) : 0.0,
                    affectedAgents: $withFinding->pluck('employee_id')->filter()->unique()->count(),
                    meetsMinSample: $meetsMin,
                    limitations: $meetsMin ? [] : ['insufficient_sample'],
                    evidenceEvaluationIds: $withFinding->pluck('id')->take(10)->map(fn ($id): string => (string) $id)->all(),
                );
            })
            ->filter()
            ->sortByDesc('occurrences')
            ->values();
    }

    private function detectByQueue(Collection $evalRows, Collection $evaluationIds, int $minSample): Collection
    {
        $failedEvalIds = $this->failedEvaluationIdSet($evaluationIds);
        $queueNames = CallQueue::whereIn('id', $evalRows->pluck('queue_id')->filter()->unique())->pluck('name', 'id');

        return $evalRows
            ->groupBy('queue_id')
            ->map(function (Collection $items, $queueId) use ($failedEvalIds, $queueNames, $minSample): ?RecurringPatternDTO {
                $withFinding = $items->filter(fn ($e): bool => (bool) $e->has_redflag || $failedEvalIds->has($e->id));
                $occurrences = $withFinding->count();

                if ($occurrences === 0) {
                    return null;
                }

                $denominator = $items->count();
                $meetsMin = $denominator >= $minSample;

                return new RecurringPatternDTO(
                    patternType: 'queue_concentration',
                    entityId: (int) $queueId,
                    label: (string) ($queueNames[$queueId] ?? '—'),
                    occurrences: $occurrences,
                    denominator: $denominator,
                    rate: $denominator > 0 ? round(($occurrences / $denominator) * 100, 1) : 0.0,
                    affectedAgents: $withFinding->pluck('employee_id')->filter()->unique()->count(),
                    meetsMinSample: $meetsMin,
                    limitations: $meetsMin ? [] : ['insufficient_sample'],
                    evidenceEvaluationIds: $withFinding->pluck('id')->take(10)->map(fn ($id): string => (string) $id)->all(),
                );
            })
            ->filter()
            ->sortByDesc('occurrences')
            ->values();
    }

    private function failedEvaluationIdSet(Collection $evaluationIds): Collection
    {
        return EvaluationScore::query()
            ->whereIn('evaluation_id', $evaluationIds)
            ->where('es_aplicable', true)
            ->whereIn('respuesta', ['no_cumple', 'parcial'])
            ->distinct()
            ->pluck('evaluation_id')
            ->flip();
    }
}
