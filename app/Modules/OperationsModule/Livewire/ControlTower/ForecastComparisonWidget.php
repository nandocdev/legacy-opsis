<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire\ControlTower;

use App\Modules\AnalyticsModule\Models\ForecastInterval;
use App\Modules\AnalyticsModule\Models\ForecastScenario;
use App\Modules\ConnectModule\Models\AgentCallPerformance;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class ForecastComparisonWidget extends Component
{
    public string $selectedDate;

    public function placeholder()
    {
        return '<div class="h-64 bg-wfm-soft border border-wfm-hairline rounded-md animate-pulse"></div>';
    }

    public function mount(string $selectedDate): void
    {
        $this->selectedDate = $selectedDate;
    }

    public function render()
    {
        $today = Carbon::parse($this->selectedDate);

        try {
            $latestScenario = ForecastScenario::whereHas('version', fn ($q) => $q->where('status', 'published'))
                ->latest()->first();

            $forecastData = collect();
            if ($latestScenario) {
                $forecastData = ForecastInterval::where('forecast_scenario_id', $latestScenario->id)
                    ->whereDate('interval_start', $today)->orderBy('interval_start')->get();
            }

            $actualCalls = AgentCallPerformance::whereDate('start_time', $today)
                ->selectRaw('EXTRACT(HOUR FROM start_time) as hour, COUNT(*) as calls')
                ->groupBy('hour')->orderBy('hour')->get()->keyBy('hour');
        } catch (QueryException $e) {
            $latestScenario = null;
            $forecastData = collect();
            $actualCalls = collect();
        }

        $hours = range(6, 17);
        $forecastSeries = [];
        $actualSeries = [];
        $categories = [];

        foreach ($hours as $h) {
            $categories[] = sprintf('%02d:00', $h);
            $forecastSeries[] = $forecastData->filter(fn ($fi) => (int) $fi->interval_start->format('H') === $h)->sum('call_volume_forecast');
            $actualSeries[] = (int) ($actualCalls[$h]->calls ?? 0);
        }

        return view('operations::livewire.control-tower.forecast-comparison-widget', [
            'chartOptions' => [
                'chart' => ['type' => 'line', 'toolbar' => ['show' => false], 'zoom' => ['enabled' => false], 'fontFamily' => 'inherit', 'height' => 220],
                'series' => [
                    ['name' => 'Forecast', 'data' => $forecastSeries, 'type' => 'line'],
                    ['name' => 'Real', 'data' => $actualSeries, 'type' => 'line'],
                ],
                'xaxis' => ['categories' => $categories, 'labels' => ['style' => ['fontSize' => '10px']]],
                'colors' => ['#6366f1', '#22c55e'],
                'stroke' => ['width' => [3, 3], 'dashArray' => [4, 0], 'curve' => 'smooth'],
                'fill' => ['opacity' => [0.08, 0.12]],
                'grid' => ['borderColor' => '#e2e8f0', 'strokeDashArray' => 2],
                'dataLabels' => ['enabled' => false],
                'legend' => ['show' => true, 'position' => 'top', 'fontSize' => '11px'],
                'markers' => ['size' => 3],
                'tooltip' => ['shared' => true],
            ],
            'hasForecast' => $latestScenario !== null,
        ]);
    }
}
