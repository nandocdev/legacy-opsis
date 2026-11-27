<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Livewire;

use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\RemoveEmployeeSupervisorAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Employees\EmployeeSupervisorQueryInterface;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ManageSupervision extends Component
{
    public string $search = '';

    public ?int $selectedEmployeeId = null;

    public ?int $supervisorEmployeeId = null;

    public string $validFrom = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Employee::class);
        $this->validFrom = now()->toDateString();
    }

    public function selectEmployee(int $employeeId): void
    {
        $employee = Employee::query()->findOrFail($employeeId);
        $this->authorize('view', $employee);
        $this->selectedEmployeeId = $employeeId;
        $this->errorMessage = '';
    }

    public function assignSupervisor(AssignEmployeeSupervisorAction $action): void
    {
        if ($this->selectedEmployeeId === null) {
            return;
        }

        $employee = Employee::query()->findOrFail($this->selectedEmployeeId);
        $this->authorize('update', $employee);
        $this->errorMessage = '';

        $this->validate([
            'supervisorEmployeeId' => ['required', 'integer'],
            'validFrom' => ['required', 'date'],
        ]);

        try {
            $action->execute(AssignEmployeeSupervisorDTO::fromArray([
                'employee_id' => $this->selectedEmployeeId,
                'supervisor_employee_id' => $this->supervisorEmployeeId,
                'valid_from' => $this->validFrom,
                'assigned_by' => Auth::id(),
            ]));

            session()->flash('success', 'Supervisor asignado correctamente.');
        } catch (PersonnelDomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function removeSupervisor(RemoveEmployeeSupervisorAction $action): void
    {
        if ($this->selectedEmployeeId === null) {
            return;
        }

        $employee = Employee::query()->findOrFail($this->selectedEmployeeId);
        $this->authorize('update', $employee);
        $this->errorMessage = '';

        try {
            $action->execute($this->selectedEmployeeId, $this->validFrom, Auth::id());
            session()->flash('success', 'Relación de supervisión finalizada.');
        } catch (PersonnelDomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(
        EmployeeDirectoryQueryInterface $directoryQuery,
        EmployeeSupervisorQueryInterface $supervisorQuery,
    ) {
        $employees = $directoryQuery->search($this->search, null, true);
        $allActive = $directoryQuery->search(null, null, true);
        $history = $this->selectedEmployeeId !== null
            ? $supervisorQuery->getSupervisorHistory($this->selectedEmployeeId)
            : [];

        return view('personnel::livewire.manage-supervision', [
            'employees' => $employees,
            'supervisors' => $allActive,
            'history' => $history,
        ]);
    }
}
