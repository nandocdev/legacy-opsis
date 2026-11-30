<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Livewire;

use App\Modules\PersonnelModule\Actions\EndEmployeeOrganizationalAssignmentAction;
use App\Modules\PersonnelModule\Actions\TransferEmployeeAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Queries\GetEmployeeOrganizationalHistoryQuery;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use App\Shared\DTOs\Employees\EmployeeSummaryDTO;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ManageOrganizationalAssignments extends Component
{
    public string $search = '';

    public string $targetSearch = '';

    /** null = Sin unidad asignada, 0 = Todos, int = ID de unidad origen */
    public ?int $sourceUnitId = null;

    public ?int $selectedEmployeeId = null;

    public ?int $targetUnitId = null;

    public string $validFrom = '';

    public string $reason = '';

    public string $errorMessage = '';

    /** @var array<int, int> */
    public array $selectedLeftIds = [];

    /** @var array<int, int> */
    public array $selectedRightIds = [];

    public bool $showHistoryModal = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Employee::class);
        $this->validFrom = now()->toDateString();
    }

    public function selectSourceUnit(?int $unitId): void
    {
        $this->sourceUnitId = $unitId;
        $this->selectedLeftIds = [];
        $this->errorMessage = '';
    }

    public function updatedSourceUnitId(): void
    {
        $this->selectedLeftIds = [];
        $this->errorMessage = '';
    }

    public function selectTargetUnit(?int $unitId): void
    {
        $this->targetUnitId = $unitId;
        $this->selectedRightIds = [];
        $this->errorMessage = '';
    }

    public function updatedTargetUnitId(): void
    {
        $this->selectedRightIds = [];
        $this->errorMessage = '';
    }

    public function toggleSelectAllLeft(): void
    {
        $ids = $this->resolveSourceEmployeeIds(app(EmployeeDirectoryQueryInterface::class));

        $this->selectedLeftIds = $this->allIdsSelected($this->selectedLeftIds, $ids) ? [] : $ids;
    }

    public function toggleSelectAllRight(): void
    {
        $ids = $this->resolveTargetEmployeeIds(app(EmployeeDirectoryQueryInterface::class));

        $this->selectedRightIds = $this->allIdsSelected($this->selectedRightIds, $ids) ? [] : $ids;
    }

    /**
     * @return array<int, int>
     */
    private function resolveSourceEmployeeIds(EmployeeDirectoryQueryInterface $directoryQuery): array
    {
        $allScopedEmployees = $directoryQuery->searchScoped((int) Auth::id(), null, null, true);

        return array_map(
            static fn (EmployeeSummaryDTO $emp): int => $emp->id,
            $this->filterSourceEmployees($allScopedEmployees)
        );
    }

    /**
     * @return array<int, int>
     */
    private function resolveTargetEmployeeIds(EmployeeDirectoryQueryInterface $directoryQuery): array
    {
        $allScopedEmployees = $directoryQuery->searchScoped((int) Auth::id(), null, null, true);

        return array_map(
            static fn (EmployeeSummaryDTO $emp): int => $emp->id,
            $this->filterTargetEmployees($allScopedEmployees)
        );
    }

    /**
     * @param  array<int, EmployeeSummaryDTO>  $allScopedEmployees
     * @return array<int, EmployeeSummaryDTO>
     */
    private function filterSourceEmployees(array $allScopedEmployees): array
    {
        $leftSearchNeedle = mb_strtolower(trim($this->search));

        return array_values(array_filter(
            $allScopedEmployees,
            function (EmployeeSummaryDTO $emp) use ($leftSearchNeedle): bool {
                if ($this->sourceUnitId === null) {
                    if ($emp->organizationalUnitId !== null) {
                        return false;
                    }
                } elseif ($this->sourceUnitId !== 0 && $emp->organizationalUnitId !== $this->sourceUnitId) {
                    return false;
                }

                if ($leftSearchNeedle === '') {
                    return true;
                }

                $haystack = mb_strtolower($emp->fullName.' '.$emp->employeeNumber.' '.$emp->email);

                return str_contains($haystack, $leftSearchNeedle);
            }
        ));
    }

    /**
     * @param  array<int, EmployeeSummaryDTO>  $allScopedEmployees
     * @return array<int, EmployeeSummaryDTO>
     */
    private function filterTargetEmployees(array $allScopedEmployees): array
    {
        if ($this->targetUnitId === null) {
            return [];
        }

        $rightSearchNeedle = mb_strtolower(trim($this->targetSearch));

        return array_values(array_filter(
            $allScopedEmployees,
            function (EmployeeSummaryDTO $emp) use ($rightSearchNeedle): bool {
                if ($emp->organizationalUnitId !== $this->targetUnitId) {
                    return false;
                }

                if ($rightSearchNeedle === '') {
                    return true;
                }

                $haystack = mb_strtolower($emp->fullName.' '.$emp->employeeNumber.' '.$emp->email);

                return str_contains($haystack, $rightSearchNeedle);
            }
        ));
    }

    /**
     * @param  array<int, int>  $selected
     * @param  array<int, int>  $visible
     */
    private function allIdsSelected(array $selected, array $visible): bool
    {
        if ($visible === []) {
            return false;
        }

        $selected = array_map('intval', $selected);

        foreach ($visible as $id) {
            if (! in_array($id, $selected, true)) {
                return false;
            }
        }

        return true;
    }

    public function selectEmployee(int $employeeId): void
    {
        $employee = Employee::query()->findOrFail($employeeId);
        $this->authorize('view', $employee);
        $this->selectedEmployeeId = $employeeId;
        $this->errorMessage = '';
    }

    public function openHistory(int $employeeId): void
    {
        $this->selectEmployee($employeeId);
        $this->showHistoryModal = true;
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

    public function moveSelectedToTarget(
        TransferEmployeeAction $action,
        OrganizationalScopeQueryInterface $scopeQuery,
    ): void {
        $this->errorMessage = '';

        if ($this->selectedLeftIds === []) {
            $this->errorMessage = 'Selecciona al menos un colaborador del panel izquierdo para mover o asignar.';

            return;
        }

        $this->validate([
            'targetUnitId' => ['required', 'integer'],
            'validFrom' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $scopeQuery->hasAccessToUnit((int) Auth::id(), (int) $this->targetUnitId, 'employees.edit.all')) {
            abort(403, 'No tienes ámbito organizacional sobre la unidad de destino.');
        }

        $moved = 0;

        try {
            foreach (array_values(array_unique(array_map('intval', $this->selectedLeftIds))) as $empId) {
                $employee = Employee::query()->findOrFail($empId);
                $this->authorize('update', $employee);

                $action->execute(AssignEmployeeToOrganizationalUnitDTO::fromArray([
                    'employee_id' => $empId,
                    'organizational_unit_id' => (int) $this->targetUnitId,
                    'valid_from' => $this->validFrom,
                    'assigned_by' => Auth::id(),
                    'reason' => $this->reason !== '' ? $this->reason : 'Movimiento desde panel organizacional',
                ]));

                $moved++;
            }

            $this->selectedLeftIds = [];
            $this->reason = '';
            session()->flash('success', "Se asignaron/transfirieron {$moved} colaborador(es) a la unidad de destino.");
        } catch (PersonnelDomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function unassign(
        int $employeeId,
        EndEmployeeOrganizationalAssignmentAction $endAction,
        OrganizationalScopeQueryInterface $scopeQuery,
    ): void {
        $this->errorMessage = '';
        $employee = Employee::query()->findOrFail($employeeId);
        $this->authorize('update', $employee);

        $this->validate([
            'validFrom' => ['required', 'date'],
        ]);

        $currentUnitId = $employee->currentOrganizationalAssignment()->value('organizational_unit_id');
        if ($currentUnitId !== null && ! $scopeQuery->hasAccessToUnit((int) Auth::id(), (int) $currentUnitId, 'employees.edit.all')) {
            abort(403, 'No tienes ámbito organizacional para desasignar este colaborador.');
        }

        try {
            $endAction->execute($employeeId, $this->validFrom);
            $this->selectedLeftIds = array_values(array_diff($this->selectedLeftIds, [$employeeId]));
            $this->selectedRightIds = array_values(array_diff($this->selectedRightIds, [$employeeId]));
            session()->flash('success', 'Colaborador desasignado de su unidad organizacional.');
        } catch (PersonnelDomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function unassignSelected(
        EndEmployeeOrganizationalAssignmentAction $endAction,
        OrganizationalScopeQueryInterface $scopeQuery,
    ): void {
        $this->errorMessage = '';
        $ids = array_values(array_unique(array_map('intval', $this->selectedRightIds)));

        if ($ids === []) {
            $this->errorMessage = 'Selecciona al menos un colaborador del panel derecho para desasignar.';

            return;
        }

        $this->validate([
            'validFrom' => ['required', 'date'],
        ]);

        $ended = 0;

        try {
            foreach ($ids as $empId) {
                $employee = Employee::query()->findOrFail($empId);
                $this->authorize('update', $employee);

                $currentUnitId = $employee->currentOrganizationalAssignment()->value('organizational_unit_id');
                if ($currentUnitId !== null && ! $scopeQuery->hasAccessToUnit((int) Auth::id(), (int) $currentUnitId, 'employees.edit.all')) {
                    abort(403, 'No tienes ámbito organizacional para desasignar uno de los colaboradores seleccionados.');
                }

                if ($endAction->execute($empId, $this->validFrom) !== null) {
                    $ended++;
                }
            }

            $this->selectedRightIds = [];
            session()->flash('success', "Se desasignaron {$ended} colaborador(es) de la unidad.");
        } catch (PersonnelDomainException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(
        EmployeeDirectoryQueryInterface $directoryQuery,
        OrganizationalStructureQueryInterface $structureQuery,
        GetEmployeeOrganizationalHistoryQuery $historyQuery,
        OrganizationalScopeQueryInterface $scopeQuery,
        OrganizationalUnitResponsibilityQueryInterface $responsibilityQuery,
    ) {
        $userId = (int) Auth::id();
        $allScopedEmployees = $directoryQuery->searchScoped($userId, null, null, true);

        $context = $scopeQuery->resolveContext($userId, 'employees.view.all');
        $tree = $structureQuery->getTree(true);
        $units = array_values(array_filter(
            $this->flattenTree($tree->roots),
            static fn (array $item): bool => $context->allowsUnit($item['id'])
        ));

        $unitCounts = [];
        $unassignedCount = 0;
        foreach ($allScopedEmployees as $emp) {
            if ($emp->organizationalUnitId === null) {
                $unassignedCount++;
            } else {
                $unitCounts[$emp->organizationalUnitId] = ($unitCounts[$emp->organizationalUnitId] ?? 0) + 1;
            }
        }

        $unitLabels = [];
        foreach ($units as $u) {
            $unitLabels[$u['id']] = $u['rawLabel'];
        }

        $sourceEmployees = $this->filterSourceEmployees($allScopedEmployees);
        $targetEmployees = $this->filterTargetEmployees($allScopedEmployees);

        $teamIds = collect($sourceEmployees)
            ->map(static fn (EmployeeSummaryDTO $emp): ?int => $emp->teamId)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $teamNames = $teamIds === []
            ? []
            : Team::query()->whereIn('id', $teamIds)->pluck('name', 'id')->all();

        $targetResponsible = $this->targetUnitId !== null
            ? $responsibilityQuery->getCurrentResponsible($this->targetUnitId)
            : null;

        $history = $this->selectedEmployeeId !== null
            ? $historyQuery->execute($this->selectedEmployeeId)
            : [];

        $selectedEmployee = $this->selectedEmployeeId !== null
            ? $directoryQuery->findById($this->selectedEmployeeId)
            : null;

        return view('personnel::livewire.manage-organizational-assignments', [
            'employees' => $allScopedEmployees,
            'sourceEmployees' => $sourceEmployees,
            'targetEmployees' => $targetEmployees,
            'teamNames' => $teamNames,
            'units' => $units,
            'unitLabels' => $unitLabels,
            'unitCounts' => $unitCounts,
            'unassignedCount' => $unassignedCount,
            'targetResponsible' => $targetResponsible,
            'history' => $history,
            'selectedEmployee' => $selectedEmployee,
        ]);
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, array{id: int, label: string, rawLabel: string}>
     */
    private function flattenTree(array $nodes): array
    {
        $items = [];
        foreach ($nodes as $node) {
            $rawLabel = "{$node->unit->code} · {$node->unit->name}";
            $items[] = [
                'id' => $node->unit->id,
                'label' => str_repeat('— ', $node->depth).$rawLabel,
                'rawLabel' => $rawLabel,
            ];
            if ($node->children !== []) {
                array_push($items, ...$this->flattenTree($node->children));
            }
        }

        return $items;
    }
}
