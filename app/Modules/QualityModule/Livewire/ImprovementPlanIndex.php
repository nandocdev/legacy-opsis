<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Repositories\CoachingRepository;
use Livewire\Component;
use Livewire\WithPagination;

class ImprovementPlanIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $employeeFilter = null;

    public ?int $ownerFilter = null;

    public ?string $statusFilter = null;

    public bool $overdueOnly = false;

    protected $queryString = [
        'search' => ['except' => ''],
        'employeeFilter' => ['except' => null],
        'ownerFilter' => ['except' => null],
        'statusFilter' => ['except' => null],
        'overdueOnly' => ['except' => false],
    ];

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render(CoachingRepository $repository)
    {
        $filters = array_filter([
            'search' => $this->search,
            'employee_id' => $this->employeeFilter,
            'owner_id' => $this->ownerFilter,
            'status' => $this->statusFilter,
            'overdue' => $this->overdueOnly ?: null,
        ], fn ($value) => $value !== null && $value !== '');

        return view('quality::livewire.coaching.plans.index', [
            'plans' => $repository->paginatePlans($filters, auth()->user()),
            'employees' => Employee::orderBy('first_name')->get(),
            'owners' => User::whereHas('roles', fn ($query) => $query->whereIn('name', [
                'supervisor', 'coordinator', 'quality-supervisor', 'quality-coordinator', 'quality-admin', 'admin',
            ]))->orderBy('name')->get(),
            'statuses' => ImprovementPlanStatus::cases(),
        ])->layout('layouts.app', ['title' => 'Planes de Mejora']);
    }
}
