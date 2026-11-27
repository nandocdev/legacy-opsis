<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Queue;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CaseSubtype;
use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Actions\Sampling\ResolveSamplingStrategyAction;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use App\Modules\QualityModule\Services\QualityAccessService;

final class FindQueueConfigContextAction
{
    public function __construct(
        private ResolveSamplingStrategyAction $resolveStrategy,
        private CalculateSamplingComplianceAction $compliance,
        private QualityAccessService $access,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(?int $selectedQueueId, ?string $periodStart, ?string $periodEnd, ?User $actor = null): array
    {
        $queues = CallQueue::with('channel')
            ->qualityEvaluable()
            ->orderBy('name')
            ->get();

        $effectiveQueueId = $selectedQueueId ?? $queues->first()?->id;

        $configurations = QueueConfiguration::with('formVersion')
            ->whereIn('queue_id', $queues->pluck('id'))
            ->get()
            ->keyBy('queue_id');

        $selected = $queues->firstWhere('id', $effectiveQueueId);
        $configuration = $configurations->get($effectiveQueueId);
        $target = $effectiveQueueId !== null
            ? SamplingTarget::where('queue_id', $effectiveQueueId)->latest('period_start')->first()
            : null;

        $formVersion = $configuration?->formVersion;
        $redFlags = $formVersion !== null
            ? $formVersion->redFlags()->with('redFlagCriteria')->get()
            : collect();

        $resolution = $effectiveQueueId !== null
            ? $this->resolveStrategy->execute($effectiveQueueId)
            : null;

        $start = $periodStart !== null && $periodStart !== '' ? $periodStart : now()->startOfMonth()->toDateString();
        $end = $periodEnd !== null && $periodEnd !== '' ? $periodEnd : now()->endOfMonth()->toDateString();

        $complianceResult = $effectiveQueueId !== null
            ? $this->compliance->execute($effectiveQueueId, $start, $end, $actor?->id)
            : null;

        $employees = $actor !== null
            ? $this->access->employeesVisibleTo($actor)->orderBy('first_name')->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'employee_number'])
            : collect();

        $caseSubtypes = CaseSubtype::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return [
            'queues' => $queues,
            'selectedQueueId' => $effectiveQueueId,
            'selected' => $selected,
            'configuration' => $configuration,
            'target' => $target,
            'formVersion' => $formVersion,
            'publishedVersions' => FormVersion::with('form')
                ->where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->get(),
            'configurationVersionObsolete' => $configuration?->formVersion !== null
                && ! $configuration->formVersion->isAvailableForNewEvaluations(),
            'redFlags' => $redFlags,
            'resolution' => $resolution,
            'compliance' => $complianceResult,
            'employees' => $employees,
            'caseSubtypes' => $caseSubtypes,
        ];
    }
}
