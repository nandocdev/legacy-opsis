<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\Channel;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Models\Evaluation;
use Livewire\Component;

class QualityDashboard extends Component
{
    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?int $queueFilter = null;

    public ?int $teamFilter = null;

    public ?int $employeeFilter = null;

    public ?int $evaluatorFilter = null;

    public ?string $channelFilter = null;

    protected $queryString = [
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
        'queueFilter' => ['except' => null],
        'teamFilter' => ['except' => null],
        'employeeFilter' => ['except' => null],
        'evaluatorFilter' => ['except' => null],
        'channelFilter' => ['except' => null],
    ];

    public function render(BuildQualityDashboardAction $action)
    {
        $data = $action->execute(array_filter([
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'queue_id' => $this->queueFilter,
            'team_id' => $this->teamFilter,
            'employee_id' => $this->employeeFilter,
            'evaluator_id' => $this->evaluatorFilter,
            'channel_id' => $this->channelFilter,
        ], fn ($value) => $value !== null && $value !== ''));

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
            'queues' => CallQueue::qualityEvaluable()->orderBy('name')->get(),
            'teams' => Team::orderBy('name')->get(),
            'evaluators' => User::whereIn('id', Evaluation::query()->operational()->select('evaluator_id')->distinct())->orderBy('name')->get(),
            'channels' => Channel::orderBy('name')->get(),
        ])->layout('layouts.app', ['title' => 'Panel de Calidad']);
    }
}
