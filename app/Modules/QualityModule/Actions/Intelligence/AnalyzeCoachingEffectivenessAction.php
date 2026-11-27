<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Intelligence;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\DTOs\Intelligence\CoachingEffectivenessDTO;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class AnalyzeCoachingEffectivenessAction
{
    private const MIN_WINDOW_SAMPLE = 2;

    private const SIGNIFICANCE_THRESHOLD = 2.0;

    public function __construct(
        private QualityAccessService $access,
        private BuildAnalyticalBaseQueryAction $baseQuery,
    ) {}

    /**
     * Analiza evolución observada alrededor de sesiones de coaching completadas/cerradas,
     * sin atribuir causalidad directa ni utilizar sesiones canceladas.
     *
     * @return Collection<int, CoachingEffectivenessDTO>
     */
    public function execute(AnalyticalContextDTO $context, ?User $viewer = null, int $minWindowSample = self::MIN_WINDOW_SAMPLE): Collection
    {
        $resolvedViewer = $viewer ?? ($context->viewerId !== null ? User::find($context->viewerId) : null);

        $sessions = CoachingSession::query()
            ->with(['employee', 'commitments', 'plans.verifications'])
            ->whereIn('status', [
                CoachingStatus::Completed->value,
                CoachingStatus::FollowUpPending->value,
                CoachingStatus::Closed->value,
            ])
            ->whereBetween('created_at', [$context->baselineStart.' 00:00:00', $context->periodEnd.' 23:59:59'])
            ->when($context->employeeId !== null, fn ($q) => $q->where('employee_id', $context->employeeId))
            ->when($context->teamId !== null, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('team_id', $context->teamId)))
            ->get();

        if ($resolvedViewer !== null) {
            $sessions = $sessions->filter(function (CoachingSession $session) use ($resolvedViewer): bool {
                if ($this->access->hasGlobalScope($resolvedViewer)) {
                    return true;
                }

                if ($session->owner_id === $resolvedViewer->id) {
                    return true;
                }

                return $this->access->canAccessEmployee($resolvedViewer, $session->employee);
            })->values();
        }

        $scoreSql = $this->baseQuery->canonicalScoreSql();

        return $sessions->map(function (CoachingSession $session) use ($minWindowSample, $scoreSql): CoachingEffectivenessDTO {
            $interventionAt = $session->completed_at ?? $session->scheduled_at ?? $session->created_at;
            $interventionDate = CarbonImmutable::instance($interventionAt)->toDateString();

            $preStart = CarbonImmutable::instance($interventionAt)->subDays(30)->toDateString();
            $postEnd = CarbonImmutable::instance($interventionAt)->addDays(30)->toDateString();

            $preStats = Evaluation::query()
                ->operational()
                ->where('status', EvaluationStatus::Completed->value)
                ->where('employee_id', $session->employee_id)
                ->where('id', '!=', $session->evaluation_id)
                ->whereBetween('dteval', [$preStart, $interventionDate])
                ->selectRaw("count(*) as total, avg({$scoreSql}) as avg_score")
                ->first();

            $postStats = Evaluation::query()
                ->operational()
                ->where('status', EvaluationStatus::Completed->value)
                ->where('employee_id', $session->employee_id)
                ->where('id', '!=', $session->evaluation_id)
                ->where('dteval', '>', $interventionDate)
                ->where('dteval', '<=', $postEnd)
                ->selectRaw("count(*) as total, avg({$scoreSql}) as avg_score")
                ->first();

            $preCount = (int) ($preStats->total ?? 0);
            $postCount = (int) ($postStats->total ?? 0);
            $hasSufficient = $preCount >= $minWindowSample && $postCount >= $minWindowSample;

            $preAvg = $preCount > 0 ? round((float) $preStats->avg_score, 1) : null;
            $postAvg = $postCount > 0 ? round((float) $postStats->avg_score, 1) : null;
            $delta = ($hasSufficient && $preAvg !== null && $postAvg !== null) ? round($postAvg - $preAvg, 1) : null;

            $limitations = [];
            if ($preCount < $minWindowSample) {
                $limitations[] = 'insufficient_pre_sample';
            }
            if ($postCount < $minWindowSample) {
                $limitations[] = 'insufficient_post_sample';
            }

            $outcome = match (true) {
                $delta === null => 'insufficient_evidence',
                $delta >= self::SIGNIFICANCE_THRESHOLD => 'favorable_change',
                $delta <= -self::SIGNIFICANCE_THRESHOLD => 'unfavorable_change',
                default => 'no_significant_change',
            };

            $commitmentsTotal = $session->commitments->count();
            $commitmentsCompleted = $session->commitments->where('status', CommitmentStatus::Completed)->count();
            $hasVerification = $session->plans->contains(fn ($plan) => $plan->verifications->isNotEmpty());

            return new CoachingEffectivenessDTO(
                sessionId: (string) $session->id,
                employeeId: (int) $session->employee_id,
                employeeName: $session->employee?->full_name ?? "Agente #{$session->employee_id}",
                interventionDate: $interventionDate,
                preAverage: $preAvg,
                postAverage: $postAvg,
                delta: $delta,
                preSampleSize: $preCount,
                postSampleSize: $postCount,
                hasSufficientSample: $hasSufficient,
                commitmentsTotal: $commitmentsTotal,
                commitmentsCompleted: $commitmentsCompleted,
                hasFormalVerification: $hasVerification,
                observedOutcome: $outcome,
                limitations: $limitations,
            );
        })->values();
    }
}
