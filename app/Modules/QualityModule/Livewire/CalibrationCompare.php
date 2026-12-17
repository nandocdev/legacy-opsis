<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Calibrations\BuildCalibrationComparisonAction;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyType;
use App\Modules\QualityModule\Exceptions\CalibrationComparisonNotAvailableException;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Repositories\CalibrationComparisonRepository;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CalibrationCompare extends Component
{
    public CalibrationSession $session;

    public ?string $discrepancyType = null;

    protected $queryString = [
        'discrepancyType' => ['except' => null],
    ];

    public function mount(CalibrationSession $session): void
    {
        Gate::authorize('compare', $session);

        $this->session = $session->load([
            'employee.team',
            'queue',
            'interaction.manualInteraction',
            'formVersion.form',
            'facilitator',
            'participants.user',
        ]);
    }

    public function render(
        BuildCalibrationComparisonAction $comparisonAction,
        CalibrationComparisonRepository $repository,
    ) {
        $comparison = null;
        $comparisonError = null;

        try {
            $comparison = $comparisonAction->execute($this->session);
        } catch (CalibrationComparisonNotAvailableException $exception) {
            $comparisonError = $exception->getMessage();
        }

        $type = $this->discrepancyType !== null
            ? CalibrationDiscrepancyType::tryFrom($this->discrepancyType)
            : null;

        return view('quality::livewire.calibrations.compare', [
            'comparison' => $comparison,
            'comparisonError' => $comparisonError,
            'discrepancies' => $comparison !== null
                ? $repository->discrepancies($this->session, $type)
                : collect(),
            'discrepancyTypes' => CalibrationDiscrepancyType::cases(),
        ])->layout('layouts.app', ['title' => 'Comparación de Calibración']);
    }
}
