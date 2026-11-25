<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationType;
use App\Modules\QualityModule\Repositories\CalibrationRepository;
use App\Modules\QualityModule\Services\CalibrationOptionsService;
use Livewire\Component;
use Livewire\WithPagination;

class CalibrationIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $statusFilter = null;

    public ?string $typeFilter = null;

    public ?int $facilitatorFilter = null;

    public ?int $participantFilter = null;

    public ?int $employeeFilter = null;

    public ?int $queueFilter = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => null],
        'typeFilter' => ['except' => null],
        'facilitatorFilter' => ['except' => null],
        'participantFilter' => ['except' => null],
        'employeeFilter' => ['except' => null],
        'queueFilter' => ['except' => null],
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
    ];

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render(CalibrationRepository $repository, CalibrationOptionsService $options)
    {
        $filters = array_filter([
            'search' => $this->search,
            'status' => $this->statusFilter,
            'type' => $this->typeFilter,
            'facilitator_id' => $this->facilitatorFilter,
            'participant_id' => $this->participantFilter,
            'employee_id' => $this->employeeFilter,
            'queue_id' => $this->queueFilter,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ], fn ($value) => $value !== null && $value !== '');

        $viewer = auth()->user();

        return view('quality::livewire.calibrations.index', [
            'sessions' => $repository->paginate($filters, $viewer),
            'counts' => $repository->counts($viewer),
            'facilitators' => $options->facilitators(),
            'participants' => $options->participants(),
            'employees' => Employee::orderBy('first_name')->get(),
            'queues' => $options->queues(),
            'statuses' => CalibrationSessionStatus::cases(),
            'types' => CalibrationType::cases(),
        ])->layout('layouts.app', ['title' => 'Calibraciones de Calidad']);
    }
}
