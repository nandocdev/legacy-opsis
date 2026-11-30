<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Livewire;

use App\Modules\OrganizationModule\Actions\ActivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\AssignOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\ChangeOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\EndOrganizationalUnitResponsibilityAction;
use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\ChangeOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\EndOrganizationalUnitResponsibilityDTO;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitResponsibilityException;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Modules\OrganizationModule\Queries\GetOrganizationalHeadcountQuery;
use App\Modules\OrganizationModule\Queries\GetOrganizationalUnitDetailQuery;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class OrganizationalUnitDetail extends Component
{
    public int $unitId;

    public string $errorMessage = '';

    public bool $showResponsibilityModal = false;

    public string $responsibilityMode = 'assign';

    public ?int $selectedEmployeeId = null;

    public string $validFrom = '';

    public string $validUntil = '';

    public string $responsibilityReason = '';

    public string $responsibilityError = '';

    public function mount(int $unit): void
    {
        $model = OrganizationalUnit::query()->findOrFail($unit);
        $this->authorize('view', $model);
        $this->unitId = $model->id;
    }

    public function activate(ActivateOrganizationalUnitAction $action): void
    {
        $model = OrganizationalUnit::query()->findOrFail($this->unitId);
        $this->authorize('update', $model);
        $this->errorMessage = '';

        try {
            $action->execute($this->unitId);
            session()->flash('success', 'Unidad activada exitosamente.');
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function deactivate(DeactivateOrganizationalUnitAction $action): void
    {
        $model = OrganizationalUnit::query()->findOrFail($this->unitId);
        $this->authorize('update', $model);
        $this->errorMessage = '';

        try {
            $action->execute($this->unitId);
            session()->flash('success', 'Unidad desactivada exitosamente.');
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openAssignModal(): void
    {
        $this->authorize('assign', OrganizationalUnitResponsibility::class);
        $this->responsibilityMode = 'assign';
        $this->selectedEmployeeId = null;
        $this->validFrom = now()->toDateString();
        $this->validUntil = '';
        $this->responsibilityReason = '';
        $this->responsibilityError = '';
        $this->showResponsibilityModal = true;
    }

    public function openChangeModal(): void
    {
        $this->authorize('change', OrganizationalUnitResponsibility::class);
        $this->responsibilityMode = 'change';
        $this->selectedEmployeeId = null;
        $this->validFrom = now()->toDateString();
        $this->validUntil = '';
        $this->responsibilityReason = '';
        $this->responsibilityError = '';
        $this->showResponsibilityModal = true;
    }

    public function openEndModal(): void
    {
        $this->authorize('end', OrganizationalUnitResponsibility::class);
        $this->responsibilityMode = 'end';
        $this->validUntil = now()->toDateString();
        $this->responsibilityReason = '';
        $this->responsibilityError = '';
        $this->showResponsibilityModal = true;
    }

    public function saveResponsibility(
        AssignOrganizationalUnitResponsibleAction $assignAction,
        ChangeOrganizationalUnitResponsibleAction $changeAction,
        EndOrganizationalUnitResponsibilityAction $endAction,
    ): void {
        $this->responsibilityError = '';
        $actorId = Auth::id();

        try {
            if ($this->responsibilityMode === 'end') {
                $this->authorize('end', OrganizationalUnitResponsibility::class);
                $this->validate([
                    'validUntil' => ['required', 'date'],
                    'responsibilityReason' => ['nullable', 'string', 'max:500'],
                ]);

                $endAction->execute(new EndOrganizationalUnitResponsibilityDTO(
                    unitId: $this->unitId,
                    validUntil: $this->validUntil,
                    endedBy: $actorId,
                    reason: $this->responsibilityReason !== '' ? $this->responsibilityReason : null,
                ));
                session()->flash('success', 'Responsabilidad finalizada exitosamente.');
            } elseif ($this->responsibilityMode === 'change') {
                $this->authorize('change', OrganizationalUnitResponsibility::class);
                $this->validate([
                    'selectedEmployeeId' => ['required', 'integer'],
                    'validFrom' => ['required', 'date'],
                    'responsibilityReason' => ['nullable', 'string', 'max:500'],
                ]);

                $changeAction->execute(new ChangeOrganizationalUnitResponsibleDTO(
                    unitId: $this->unitId,
                    newEmployeeId: (int) $this->selectedEmployeeId,
                    validFrom: $this->validFrom,
                    assignedBy: $actorId,
                    reason: $this->responsibilityReason !== '' ? $this->responsibilityReason : null,
                ));
                session()->flash('success', 'Responsable actualizado exitosamente.');
            } else {
                $this->authorize('assign', OrganizationalUnitResponsibility::class);
                $this->validate([
                    'selectedEmployeeId' => ['required', 'integer'],
                    'validFrom' => ['required', 'date'],
                    'validUntil' => ['nullable', 'date', 'after_or_equal:validFrom'],
                    'responsibilityReason' => ['nullable', 'string', 'max:500'],
                ]);

                $assignAction->execute(new AssignOrganizationalUnitResponsibleDTO(
                    unitId: $this->unitId,
                    employeeId: (int) $this->selectedEmployeeId,
                    validFrom: $this->validFrom,
                    validUntil: $this->validUntil !== '' ? $this->validUntil : null,
                    assignedBy: $actorId,
                    reason: $this->responsibilityReason !== '' ? $this->responsibilityReason : null,
                ));
                session()->flash('success', 'Responsable asignado exitosamente.');
            }

            $this->showResponsibilityModal = false;
        } catch (OrganizationalUnitResponsibilityException $e) {
            $this->responsibilityError = $e->getMessage();
        }
    }

    public function render(
        GetOrganizationalUnitDetailQuery $detailQuery,
        GetOrganizationalHeadcountQuery $headcountQuery,
        OrganizationalUnitResponsibilityQueryInterface $responsibilityQuery,
        EmployeeDirectoryQueryInterface $employeeDirectory,
    ) {
        $detail = $detailQuery->execute($this->unitId);
        abort_if($detail === null, 404);

        $currentResponsible = $responsibilityQuery->getCurrentResponsible($this->unitId);
        $responsibilityHistory = $responsibilityQuery->getResponsibilityHistory($this->unitId);
        $activeEmployees = $this->showResponsibilityModal && $this->responsibilityMode !== 'end'
            ? $employeeDirectory->search(isActive: true)
            : [];

        return view('organization::livewire.organizational-unit-detail', [
            'detail' => $detail,
            'headcount' => $headcountQuery->execute($this->unitId),
            'currentResponsible' => $currentResponsible,
            'responsibilityHistory' => $responsibilityHistory,
            'activeEmployees' => $activeEmployees,
        ]);
    }
}
