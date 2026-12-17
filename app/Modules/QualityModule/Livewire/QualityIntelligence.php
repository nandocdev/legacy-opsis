<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Actions\Intelligence\AnalyzeCoachingEffectivenessAction;
use App\Modules\QualityModule\Actions\Intelligence\AnalyzeQualityTrendsAction;
use App\Modules\QualityModule\Actions\Intelligence\DetectQualityRiskSignalsAction;
use App\Modules\QualityModule\Actions\Intelligence\DetectRecurringFindingsAction;
use App\Modules\QualityModule\Actions\Intelligence\IdentifyImprovementOpportunitiesAction;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use Livewire\Component;

class QualityIntelligence extends Component
{
    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?int $queueFilter = null;

    public ?int $teamFilter = null;

    public int $minSampleSize = 5;

    public ?string $sourceTypeFilter = null;

    protected $queryString = [
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
        'queueFilter' => ['except' => null],
        'teamFilter' => ['except' => null],
        'minSampleSize' => ['except' => 5],
        'sourceTypeFilter' => ['except' => null],
    ];

    public function render(
        BuildQualityDashboardAction $dashboardAction,
        AnalyzeQualityTrendsAction $trendsAction,
        DetectRecurringFindingsAction $recurringAction,
        DetectQualityRiskSignalsAction $signalsAction,
        AnalyzeCoachingEffectivenessAction $coachingAction,
        IdentifyImprovementOpportunitiesAction $opportunitiesAction,
    ) {
        $viewer = auth()->user();

        $context = AnalyticalContextDTO::fromFilters([
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'queue_id' => $this->queueFilter,
            'team_id' => $this->teamFilter,
            'min_sample_size' => max(1, $this->minSampleSize),
            'source_type' => $this->sourceTypeFilter,
        ], $viewer?->id);

        $options = $dashboardAction->filterOptions($viewer);

        return view('quality::livewire.quality-intelligence', [
            'context' => $context,
            'trends' => $trendsAction->execute($context, $viewer),
            'recurring' => $recurringAction->execute($context, $viewer),
            'signals' => $signalsAction->execute($context, $viewer),
            'coaching' => $coachingAction->execute($context, $viewer),
            'opportunities' => $opportunitiesAction->execute($context, $viewer),
            'queues' => $options['queues'],
            'teams' => $options['teams'],
        ])->layout('layouts.app', ['title' => 'Inteligencia de Calidad']);
    }
}
