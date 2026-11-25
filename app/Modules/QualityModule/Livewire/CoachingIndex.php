<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Repositories\CoachingRepository;
use Livewire\Component;
use Livewire\WithPagination;

class CoachingIndex extends Component
{
    use WithPagination;

    public string $tab = 'sessions';

    public string $search = '';

    public ?int $employeeFilter = null;

    public ?int $ownerFilter = null;

    public ?int $teamFilter = null;

    public ?int $queueFilter = null;

    public ?string $statusFilter = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public bool $overdueOnly = false;

    protected $queryString = [
        'tab' => ['except' => 'sessions'],
        'search' => ['except' => ''],
        'employeeFilter' => ['except' => null],
        'ownerFilter' => ['except' => null],
        'teamFilter' => ['except' => null],
        'queueFilter' => ['except' => null],
        'statusFilter' => ['except' => null],
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
        'overdueOnly' => ['except' => false],
    ];

    public function updating(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->statusFilter = null;
        $this->overdueOnly = false;
        $this->resetPage();
    }

    public function render(CoachingRepository $repository)
    {
        $filters = array_filter([
            'search' => $this->search,
            'employee_id' => $this->employeeFilter,
            'owner_id' => $this->ownerFilter,
            'team_id' => $this->teamFilter,
            'queue_id' => $this->queueFilter,
            'status' => $this->statusFilter,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'overdue' => $this->overdueOnly ?: null,
        ], fn ($value) => $value !== null && $value !== '');

        $viewer = auth()->user();

        $records = match ($this->tab) {
            'commitments' => $repository->paginateCommitments($filters, $viewer),
            'plans' => $repository->paginatePlans($filters, $viewer),
            default => $repository->paginateSessions($filters, $viewer),
        };

        return view('quality::livewire.coaching.index', [
            'records' => $records,
            'counts' => $repository->counts($viewer),
            'employees' => Employee::orderBy('first_name')->get(),
            'owners' => User::whereHas('roles', fn ($query) => $query->whereIn('name', [
                'supervisor', 'coordinator', 'quality-supervisor', 'quality-coordinator', 'quality-admin', 'admin',
            ]))->orderBy('name')->get(),
            'teams' => Team::orderBy('name')->get(),
            'queues' => CallQueue::qualityEvaluable()->orderBy('name')->get(),
            'sessionStatuses' => CoachingStatus::cases(),
            'commitmentStatuses' => CommitmentStatus::cases(),
            'planStatuses' => ImprovementPlanStatus::cases(),
        ])->layout('layouts.app', ['title' => 'Coaching y Mejora Continua']);
    }
}
