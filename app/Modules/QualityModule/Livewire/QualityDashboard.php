<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use Livewire\Component;

class QualityDashboard extends Component
{
    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?int $queueFilter = null;

    public ?int $teamFilter = null;

    public ?int $organizationalUnitFilter = null;

    public ?int $employeeFilter = null;

    public ?int $evaluatorFilter = null;

    public ?string $channelFilter = null;

    protected $queryString = [
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
        'queueFilter' => ['except' => null],
        'teamFilter' => ['except' => null],
        'organizationalUnitFilter' => ['except' => null],
        'employeeFilter' => ['except' => null],
        'evaluatorFilter' => ['except' => null],
        'channelFilter' => ['except' => null],
    ];

    public function render(BuildQualityDashboardAction $action)
    {
        $viewer = auth()->user();

        $data = $action->execute(array_filter([
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'queue_id' => $this->queueFilter,
            'team_id' => $this->teamFilter,
            'organizational_unit_id' => $this->organizationalUnitFilter,
            'employee_id' => $this->employeeFilter,
            'evaluator_id' => $this->evaluatorFilter,
            'channel_id' => $this->channelFilter,
        ], fn ($value) => $value !== null && $value !== ''), $viewer);

        $options = $action->filterOptions($viewer);

        $trendOptions = [
            'chart' => ['type' => 'line', 'height' => 260, 'toolbar' => ['show' => false]],
            'series' => [
                ['name' => 'Score promedio', 'data' => $data['trend']->pluck('average')->all()],
            ],
            'xaxis' => ['categories' => $data['trend']->pluck('date')->all()],
            'stroke' => ['curve' => 'smooth', 'width' => 2],
            'colors' => ['#0d9488'],
            'dataLabels' => ['enabled' => false],
            'grid' => ['borderColor' => '#e2e8f0'],
        ];

        $queueOptions = [
            'chart' => ['type' => 'bar', 'height' => 260, 'toolbar' => ['show' => false]],
            'series' => [
                ['name' => 'Evaluaciones', 'data' => $data['queue_distribution']->pluck('total')->all()],
            ],
            'xaxis' => ['categories' => $data['queue_distribution']->pluck('label')->all()],
            'colors' => ['#0284c7'],
            'dataLabels' => ['enabled' => false],
            'grid' => ['borderColor' => '#e2e8f0'],
        ];

        return view('quality::livewire.quality-dashboard', [
            'data' => $data,
            'trendOptions' => $trendOptions,
            'queueOptions' => $queueOptions,
            'queues' => $options['queues'],
            'teams' => $options['teams'],
            'evaluators' => $options['evaluators'],
            'channels' => $options['channels'],
        ])->layout('layouts.app', ['title' => 'Panel de Calidad']);
    }
}
