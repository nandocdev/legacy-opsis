<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Livewire;

use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Queries\GetEmployeeOrganizationalHistoryQuery;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ManageOrganizationalAssignments extends Component
{
    public string $search = '';

    public ?int $selectedEmployeeId = null;

    public ?int $targetUnitId = null;

    public string $validFrom = '';

    public string $reason = '';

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

    public function transfer(
        TransferEmployeeAction $action,
        OrganizationalScopeQueryInterface $scopeQuery,
    ): void {
        if ($this->selectedEmployeeId === null) {
            return;
        }

        $employee = Employee::query()->findOrFail($this->selectedEmployeeId);
        $this->authorize('update', $employee);
        $this->errorMessage = '';

        $this->validate([
            'targetUnitId' => ['required', 'integer'],
            'validFrom' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $scopeQuery->hasAccessToUnit((int) Auth::id(), (int) $this->targetUnitId, 'employees.edit.all')) {
            abort(403, 'No tienes ámbito organizacional sobre la unidad de destino.');
        }

        try {
            $action->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
                'employee_id' => $this->selectedEmployeeId,
                'organizational_unit_id' => $this->targetUnitId,
                'valid_from' => $this->validFrom,
                'assigned_by' => Auth::id(),
                'reason' => $this->reason,
            ]));

            $this->reason = '';
            session()->flash('success', 'Asignación organizacional actualizada.');
        } catch (PersonnelDomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(
        EmployeeDirectoryQueryInterface $directoryQuery,
        OrganizationalStructureQueryInterface $structureQuery,
        GetEmployeeOrganizationalHistoryQuery $historyQuery,
        OrganizationalScopeQueryInterface $scopeQuery,
    ) {
        $userId = (int) Auth::id();
        $employees = $directoryQuery->searchScoped($userId, $this->search, null, true);
        $context = $scopeQuery->resolveContext($userId, 'employees.view.all');
        $tree = $structureQuery->getTree(true);
        $units = array_values(array_filter(
            $this->flattenTree($tree->roots),
            static fn (array $item): bool => $context->allowsUnit($item['id'])
        ));
        $history = $this->selectedEmployeeId !== null
            ? $historyQuery->execute($this->selectedEmployeeId)
            : [];

        return view('personnel::livewire.manage-organizational-assignments', [
            'employees' => $employees,
            'units' => $units,
            'history' => $history,
        ]);
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, array{id: int, label: string}>
     */
    private function flattenTree(array $nodes): array
    {
        $items = [];
        foreach ($nodes as $node) {
            $items[] = [
                'id' => $node->unit->id,
                'label' => str_repeat('— ', $node->depth)."{$node->unit->code} · {$node->unit->name}",
            ];
            if ($node->children !== []) {
                array_push($items, ...$this->flattenTree($node->children));
            }
        }

        return $items;
    }
}
