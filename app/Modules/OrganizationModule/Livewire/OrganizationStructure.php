<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Livewire;

use App\Modules\OrganizationModule\Actions\ActivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\AssignOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\ChangeOrganizationalUnitResponsibleAction;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\EndOrganizationalUnitResponsibilityAction;
use App\Modules\OrganizationModule\Actions\MoveOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\ReorderOrganizationalUnitsAction;
use App\Modules\OrganizationModule\Actions\UpdateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\AssignOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\ChangeOrganizationalUnitResponsibleDTO;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\DTOs\EndOrganizationalUnitResponsibilityDTO;
use App\Modules\OrganizationModule\DTOs\UpdateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitResponsibilityException;
use App\Modules\OrganizationModule\Livewire\Forms\OrganizationalUnitForm;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\OrganizationalUnitResponsibility;
use App\Modules\OrganizationModule\Queries\GetOrganizationalTreeQuery;
use App\Shared\Contracts\Employees\EmployeeDirectoryQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitResponsibilityQueryInterface;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitResponsibleDTO;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizationStructure extends Component
{
    use WithFileUploads;

    public OrganizationalUnitForm $form;

    public string $search = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    public string $responsibilityFilter = '';

    /** @var array<int, int> */
    public array $expandedIds = [];

    public bool $showUnitModal = false;

    public ?int $editingUnitId = null;

    public ?int $currentResponsibleEmployeeId = null;

    public bool $showMoveModal = false;

    public ?int $movingUnitId = null;

    public ?int $targetParentId = null;

    public string $errorMessage = '';

    public $importFile = null;

    public bool $showImportModal = false;

    /** @var array<int, string> */
    public array $importErrors = [];

    public string $importSummary = '';

    public function mount(GetOrganizationalTreeQuery $treeQuery): void
    {
        $this->authorize('viewAny', OrganizationalUnit::class);

        $tree = $treeQuery->execute();
        $this->expandedIds = array_map(
            static fn (OrganizationalTreeNodeDTO $node): int => $node->unit->id,
            $tree->roots
        );
    }

    public function toggleExpand(int $unitId): void
    {
        if (in_array($unitId, $this->expandedIds, true)) {
            $this->expandedIds = array_values(array_diff($this->expandedIds, [$unitId]));
        } else {
            $this->expandedIds[] = $unitId;
        }
    }

    public function expandAll(GetOrganizationalTreeQuery $treeQuery): void
    {
        $tree = $treeQuery->execute();
        $this->expandedIds = $this->collectAllIds($tree->roots);
    }

    public function collapseAll(): void
    {
        $this->expandedIds = [];
    }

    public function openCreateModal(?int $parentId = null): void
    {
        $this->authorize('create', OrganizationalUnit::class);
        $this->resetValidation();
        $this->errorMessage = '';
        $this->editingUnitId = null;
        $this->currentResponsibleEmployeeId = null;
        $this->form->reset();
        $this->form->parent_id = $parentId;
        $this->form->type = $parentId === null
            ? OrganizationalUnitType::Directorate->value
            : OrganizationalUnitType::Unit->value;
        $this->form->is_active = true;
        $this->form->responsible_employee_id = null;
        $this->showUnitModal = true;
    }

    public function openEditModal(
        int $unitId,
        OrganizationalUnitLookupInterface $lookup,
        OrganizationalUnitResponsibilityQueryInterface $responsibilityQuery,
    ): void {
        $unit = OrganizationalUnit::query()->findOrFail($unitId);
        $this->authorize('update', $unit);

        $dto = $lookup->findById($unitId);
        if ($dto === null) {
            return;
        }

        $currentResponsible = $responsibilityQuery->getCurrentResponsible($unitId);

        $this->resetValidation();
        $this->errorMessage = '';
        $this->editingUnitId = $dto->id;
        $this->currentResponsibleEmployeeId = $currentResponsible?->employeeId;
        $this->form->parent_id = $dto->parentId;
        $this->form->code = $dto->code;
        $this->form->name = $dto->name;
        $this->form->acronym = $dto->acronym ?? '';
        $this->form->type = $dto->type;
        $this->form->description = $dto->description ?? '';
        $this->form->sort_order = $dto->sortOrder;
        $this->form->is_active = $dto->isActive;
        $this->form->responsible_employee_id = $currentResponsible?->employeeId;
        $this->showUnitModal = true;
    }

    public function saveUnit(
        CreateOrganizationalUnitAction $createAction,
        UpdateOrganizationalUnitAction $updateAction,
        AssignOrganizationalUnitResponsibleAction $assignResponsibleAction,
        ChangeOrganizationalUnitResponsibleAction $changeResponsibleAction,
        EndOrganizationalUnitResponsibilityAction $endResponsibilityAction,
    ): void {
        $this->errorMessage = '';

        if ($this->editingUnitId === null) {
            $this->authorize('create', OrganizationalUnit::class);
        } else {
            $unit = OrganizationalUnit::query()->findOrFail($this->editingUnitId);
            $this->authorize('update', $unit);
        }

        $this->form->validate();

        $desiredResponsibleId = $this->form->responsible_employee_id ?: null;

        try {
            if ($this->editingUnitId === null) {
                $created = $createAction->execute(CreateOrganizationalUnitDTO::fromArray([
                    'parent_id' => $this->form->parent_id,
                    'code' => $this->form->code,
                    'name' => $this->form->name,
                    'acronym' => $this->form->acronym,
                    'type' => $this->form->type,
                    'description' => $this->form->description,
                    'sort_order' => $this->form->sort_order,
                    'is_active' => $this->form->is_active,
                ]));

                if ($desiredResponsibleId !== null && $created->is_active) {
                    $this->authorize('assign', OrganizationalUnitResponsibility::class);
                    $assignResponsibleAction->execute(new AssignOrganizationalUnitResponsibleDTO(
                        unitId: (int) $created->id,
                        employeeId: $desiredResponsibleId,
                        validFrom: now()->toDateString(),
                        assignedBy: Auth::id(),
                        reason: 'Nombramiento inicial al crear unidad',
                    ));
                }

                if ($created->parent_id !== null && ! in_array((int) $created->parent_id, $this->expandedIds, true)) {
                    $this->expandedIds[] = (int) $created->parent_id;
                }
                session()->flash('success', 'Unidad organizacional creada exitosamente.');
            } else {
                $updated = $updateAction->execute($this->editingUnitId, UpdateOrganizationalUnitDTO::fromArray([
                    'code' => $this->form->code,
                    'name' => $this->form->name,
                    'acronym' => $this->form->acronym,
                    'type' => $this->form->type,
                    'description' => $this->form->description,
                    'sort_order' => $this->form->sort_order,
                ]));

                if ($desiredResponsibleId !== $this->currentResponsibleEmployeeId && $updated->is_active) {
                    $today = now()->toDateString();
                    $actorId = Auth::id();

                    if ($this->currentResponsibleEmployeeId === null && $desiredResponsibleId !== null) {
                        $this->authorize('assign', OrganizationalUnitResponsibility::class);
                        $assignResponsibleAction->execute(new AssignOrganizationalUnitResponsibleDTO(
                            unitId: (int) $updated->id,
                            employeeId: $desiredResponsibleId,
                            validFrom: $today,
                            assignedBy: $actorId,
                            reason: 'Asignación desde estructura organizacional',
                        ));
                    } elseif ($this->currentResponsibleEmployeeId !== null && $desiredResponsibleId !== null) {
                        $this->authorize('change', OrganizationalUnitResponsibility::class);
                        $changeResponsibleAction->execute(new ChangeOrganizationalUnitResponsibleDTO(
                            unitId: (int) $updated->id,
                            newEmployeeId: $desiredResponsibleId,
                            validFrom: $today,
                            assignedBy: $actorId,
                            reason: 'Cambio desde estructura organizacional',
                        ));
                    } elseif ($this->currentResponsibleEmployeeId !== null && $desiredResponsibleId === null) {
                        $this->authorize('end', OrganizationalUnitResponsibility::class);
                        $endResponsibilityAction->execute(new EndOrganizationalUnitResponsibilityDTO(
                            unitId: (int) $updated->id,
                            validUntil: $today,
                            endedBy: $actorId,
                            reason: 'Finalización desde estructura organizacional',
                        ));
                    }
                }

                session()->flash('success', 'Unidad organizacional actualizada exitosamente.');
            }

            $this->showUnitModal = false;
            $this->editingUnitId = null;
            $this->currentResponsibleEmployeeId = null;
        } catch (OrganizationalUnitHierarchyException|OrganizationalUnitResponsibilityException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openMoveModal(int $unitId, OrganizationalUnitLookupInterface $lookup): void
    {
        $unit = OrganizationalUnit::query()->findOrFail($unitId);
        $this->authorize('update', $unit);

        $dto = $lookup->findById($unitId);
        if ($dto === null) {
            return;
        }

        $this->errorMessage = '';
        $this->movingUnitId = $dto->id;
        $this->targetParentId = $dto->parentId;
        $this->showMoveModal = true;
    }

    public function confirmMove(MoveOrganizationalUnitAction $moveAction): void
    {
        if ($this->movingUnitId === null) {
            return;
        }

        $unit = OrganizationalUnit::query()->findOrFail($this->movingUnitId);
        $this->authorize('update', $unit);

        try {
            $newParentId = $this->targetParentId ?: null;
            $moveAction->execute($this->movingUnitId, $newParentId);
            if ($newParentId !== null && ! in_array($newParentId, $this->expandedIds, true)) {
                $this->expandedIds[] = $newParentId;
            }
            $this->showMoveModal = false;
            $this->movingUnitId = null;
            session()->flash('success', 'Unidad trasladada exitosamente.');
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function activateUnit(int $unitId, ActivateOrganizationalUnitAction $action): void
    {
        $unit = OrganizationalUnit::query()->findOrFail($unitId);
        $this->authorize('update', $unit);
        $this->errorMessage = '';

        try {
            $action->execute($unitId);
            session()->flash('success', 'Unidad activada exitosamente.');
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function deactivateUnit(int $unitId, DeactivateOrganizationalUnitAction $action): void
    {
        $unit = OrganizationalUnit::query()->findOrFail($unitId);
        $this->authorize('update', $unit);
        $this->errorMessage = '';

        try {
            $action->execute($unitId);
            session()->flash('success', 'Unidad desactivada exitosamente.');
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function moveOrder(
        int $unitId,
        string $direction,
        GetOrganizationalTreeQuery $treeQuery,
        ReorderOrganizationalUnitsAction $reorderAction,
    ): void {
        $unit = OrganizationalUnit::query()->findOrFail($unitId);
        $this->authorize('update', $unit);

        $tree = $treeQuery->execute();
        $siblings = $this->findSiblings($tree->roots, $unit->parent_id !== null ? (int) $unit->parent_id : null);
        $ids = array_map(static fn (OrganizationalUnitDTO $dto): int => $dto->id, $siblings);

        $index = array_search($unitId, $ids, true);
        if ($index === false) {
            return;
        }

        $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($ids[$swapWith])) {
            return;
        }

        [$ids[$index], $ids[$swapWith]] = [$ids[$swapWith], $ids[$index]];

        try {
            $reorderAction->execute($unit->parent_id !== null ? (int) $unit->parent_id : null, $ids);
        } catch (OrganizationalUnitHierarchyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openImportModal(): void
    {
        $this->authorize('create', OrganizationalUnit::class);
        $this->importFile = null;
        $this->importErrors = [];
        $this->importSummary = '';
        $this->showImportModal = true;
    }

    public function exportCsv(GetOrganizationalTreeQuery $treeQuery): StreamedResponse
    {
        $this->authorize('viewAny', OrganizationalUnit::class);

        $order = array_column($this->flattenNodes($treeQuery->execute()->roots), 'id');
        $units = OrganizationalUnit::query()
            ->with('parent:id,code')
            ->whereIn('id', $order !== [] ? $order : [0])
            ->get()
            ->keyBy('id');

        $rows = [];
        foreach ($order as $id) {
            $unit = $units->get($id);
            if ($unit === null) {
                continue;
            }
            $rows[] = [
                $unit->code,
                $unit->parent?->code ?? '',
                $unit->name,
                $unit->acronym ?? '',
                $unit->getRawOriginal('type'),
                $unit->sort_order,
                $unit->description ?? '',
                $unit->is_active ? '1' : '0',
            ];
        }

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['code', 'parent_code', 'name', 'acronym', 'type', 'sort_order', 'description', 'is_active']);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 'estructura_organizacional_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function importCsv(
        CreateOrganizationalUnitAction $createAction,
        UpdateOrganizationalUnitAction $updateAction,
        ActivateOrganizationalUnitAction $activateAction,
        DeactivateOrganizationalUnitAction $deactivateAction,
    ): void {
        $this->importErrors = [];
        $this->importSummary = '';

        $this->validate(['importFile' => 'required|file|max:2048']);

        $rows = $this->parseImportCsv();
        if ($rows === null) {
            return;
        }

        $created = 0;
        $updated = 0;

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            try {
                $result = $this->applyImportRow($row, $createAction, $updateAction, $activateAction, $deactivateAction);
                if ($result === 'created') {
                    $created++;
                } elseif ($result === 'updated') {
                    $updated++;
                }
            } catch (OrganizationalUnitHierarchyException|OrganizationalUnitResponsibilityException $e) {
                $this->importErrors[] = "Fila {$line}: {$e->getMessage()}";
            } catch (AuthorizationException) {
                $this->importErrors[] = "Fila {$line}: sin permiso para esta operación.";
            }
        }

        $this->importFile = null;
        $this->importSummary = "Importación completada: {$created} creadas, {$updated} actualizadas, ".count($this->importErrors).' con errores.';
    }

    /**
     * @return array<int, array<string, string>>|null filas(parseadas) o null si el archivo es inválido
     */
    private function parseImportCsv(): ?array
    {
        $raw = @file_get_contents($this->importFile->getRealPath());
        if ($raw === false || trim($raw) === '') {
            $this->importErrors[] = 'El archivo está vacío.';
            $this->importSummary = 'Importación sin cambios.';

            return null;
        }

        $lines = preg_split('/\r\n|\n|\r/', trim($raw));
        $delimiter = str_contains($lines[0], ';') ? ';' : ',';
        $headers = array_map(static fn ($h): string => mb_strtolower(trim((string) $h, " \t\n\r\0\x0B\"'")), str_getcsv($lines[0], $delimiter));

        $required = ['code', 'name'];
        foreach ($required as $column) {
            if (! in_array($column, $headers, true)) {
                $this->importErrors[] = "Falta la columna requerida: {$column}.";
            }
        }
        if ($this->importErrors !== []) {
            $this->importSummary = 'Importación sin cambios.';

            return null;
        }

        $rows = [];
        foreach (array_slice($lines, 1) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $values = str_getcsv($line, $delimiter);
            $row = [];
            foreach ($headers as $i => $header) {
                $row[$header] = trim((string) ($values[$i] ?? ''));
            }
            if ($row['code'] === '' && $row['name'] === '') {
                continue;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function applyImportRow(
        array $row,
        CreateOrganizationalUnitAction $createAction,
        UpdateOrganizationalUnitAction $updateAction,
        ActivateOrganizationalUnitAction $activateAction,
        DeactivateOrganizationalUnitAction $deactivateAction,
    ): ?string {
        $code = trim($row['code'] ?? '');
        if ($code === '') {
            throw new OrganizationalUnitHierarchyException('Código vacío.');
        }

        $existing = OrganizationalUnit::query()->withTrashed()->where('code', $code)->first();

        if ($existing === null) {
            $this->authorize('create', OrganizationalUnit::class);

            $name = trim($row['name'] ?? '');
            if ($name === '') {
                throw new OrganizationalUnitHierarchyException("Unidad {$code}: el nombre es obligatorio para crear.");
            }

            $type = trim($row['type'] ?? '') !== '' ? trim($row['type']) : OrganizationalUnitType::Unit->value;
            if (OrganizationalUnitType::tryFrom($type) === null) {
                throw new OrganizationalUnitHierarchyException("Unidad {$code}: tipo inválido '{$type}'.");
            }

            $parentId = null;
            $parentCode = trim($row['parent_code'] ?? '');
            if ($parentCode !== '') {
                $parentId = OrganizationalUnit::query()->where('code', $parentCode)->value('id');
                if ($parentId === null) {
                    throw new OrganizationalUnitHierarchyException("Unidad {$code}: unidad superior '{$parentCode}' no existe.");
                }
            }

            $createAction->execute(CreateOrganizationalUnitDTO::fromArray([
                'parent_id' => $parentId,
                'code' => $code,
                'name' => $name,
                'acronym' => trim($row['acronym'] ?? '') !== '' ? trim($row['acronym']) : null,
                'type' => $type,
                'description' => trim($row['description'] ?? '') !== '' ? trim($row['description']) : null,
                'sort_order' => is_numeric(trim($row['sort_order'] ?? '')) ? (int) trim($row['sort_order']) : 0,
                'is_active' => $this->parseImportBool($row['is_active'] ?? '1', true),
            ]));

            return 'created';
        }

        if ($existing->trashed()) {
            throw new OrganizationalUnitHierarchyException("Unidad {$code}: está eliminada, no se puede actualizar por importación.");
        }

        $this->authorize('update', $existing);

        $payload = [];
        foreach (['name' => 'name', 'acronym' => 'acronym', 'description' => 'description'] as $csv => $field) {
            if (trim($row[$csv] ?? '') !== '') {
                $payload[$field] = trim($row[$csv]);
            }
        }
        if (trim($row['type'] ?? '') !== '') {
            if (OrganizationalUnitType::tryFrom(trim($row['type'])) === null) {
                throw new OrganizationalUnitHierarchyException("Unidad {$code}: tipo inválido '".trim($row['type'])."'.");
            }
            $payload['type'] = trim($row['type']);
        }
        if (is_numeric(trim($row['sort_order'] ?? ''))) {
            $payload['sort_order'] = (int) trim($row['sort_order']);
        }

        $touched = false;
        if ($payload !== []) {
            $updateAction->execute((int) $existing->id, UpdateOrganizationalUnitDTO::fromArray(array_merge(
                [
                    'code' => $existing->code,
                    'name' => $existing->name,
                    'type' => $existing->getRawOriginal('type'),
                    'sort_order' => $existing->sort_order,
                ],
                $payload
            )));
            $touched = true;
        }

        // parent_code solo aplica al crear; en actualización se ignora para no mover jerarquías por accidente.
        if (trim($row['is_active'] ?? '') !== '') {
            $desired = $this->parseImportBool($row['is_active'], $existing->is_active);
            if ($desired && ! $existing->is_active) {
                $activateAction->execute((int) $existing->id);
                $touched = true;
            } elseif (! $desired && $existing->is_active) {
                $deactivateAction->execute((int) $existing->id);
                $touched = true;
            }
        }

        return $touched ? 'updated' : null;
    }

    private function parseImportBool(string $value, bool $default): bool
    {
        $normalized = mb_strtolower(trim($value));
        if (in_array($normalized, ['1', 'true', 'sí', 'si', 's'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'false', 'no', 'n'], true)) {
            return false;
        }

        return $default;
    }

    public function render(
        GetOrganizationalTreeQuery $treeQuery,
        OrganizationalUnitResponsibilityQueryInterface $responsibilityQuery,
        EmployeeDirectoryQueryInterface $employeeDirectory,
    ) {
        $tree = $treeQuery->execute();
        $allIds = $this->collectAllIds($tree->roots);
        $responsibles = $responsibilityQuery->getCurrentResponsiblesForUnits($allIds);
        $unitsWithoutResponsibleCount = count($responsibilityQuery->getUnitsWithoutResponsible());
        $memberCounts = $this->buildMemberCounts($tree->roots, $this->directMemberCounts($employeeDirectory));
        $flatUnits = $this->flattenNodes($tree->roots);
        $visibleRows = $this->buildVisibleRows($tree->roots, $responsibles);
        $activeEmployees = $this->showUnitModal
            ? $employeeDirectory->search(isActive: true)
            : [];

        return view('organization::livewire.organization-structure', [
            'visibleRows' => $visibleRows,
            'flatUnits' => $flatUnits,
            'totalUnits' => $tree->totalUnits,
            'typeOptions' => OrganizationalUnitType::options(),
            'responsibles' => $responsibles,
            'memberCounts' => $memberCounts,
            'unitsWithoutResponsibleCount' => $unitsWithoutResponsibleCount,
            'activeEmployees' => $activeEmployees,
        ]);
    }

    /**
     * Miembros directos por unidad (adscripción vigente), en una sola consulta.
     *
     * @return array<int, int> unit_id => cantidad directa
     */
    private function directMemberCounts(EmployeeDirectoryQueryInterface $employeeDirectory): array
    {
        $counts = [];
        foreach ($employeeDirectory->search() as $member) {
            if ($member->organizationalUnitId !== null) {
                $counts[$member->organizationalUnitId] = ($counts[$member->organizationalUnitId] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * Agrega directos + nivel inferior inmediato por unidad (sin recursión:
     * el total de una unidad es la suma de los directos de sus hijas).
     *
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @param  array<int, int>  $directCounts
     * @return array<int, array{direct: int, total: int}>
     */
    private function buildMemberCounts(array $nodes, array $directCounts): array
    {
        $counts = [];
        foreach ($nodes as $node) {
            $childCounts = $this->buildMemberCounts($node->children, $directCounts);
            foreach ($childCounts as $childId => $child) {
                $counts[$childId] = $child;
            }
            $lowerLevelTotal = 0;
            foreach ($node->children as $child) {
                $lowerLevelTotal += $directCounts[$child->unit->id] ?? 0;
            }
            $counts[$node->unit->id] = [
                'direct' => $directCounts[$node->unit->id] ?? 0,
                'total' => $lowerLevelTotal,
            ];
        }

        return $counts;
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, int>
     */
    private function collectAllIds(array $nodes): array
    {
        $ids = [];
        foreach ($nodes as $node) {
            $ids[] = $node->unit->id;
            if ($node->children !== []) {
                array_push($ids, ...$this->collectAllIds($node->children));
            }
        }

        return $ids;
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @param  array<int, OrganizationalUnitResponsibleDTO>  $responsibles
     * @return array<int, array{node: OrganizationalTreeNodeDTO, hasChildren: bool, isExpanded: bool}>
     */
    private function buildVisibleRows(array $nodes, array $responsibles = []): array
    {
        $hasFilters = trim($this->search) !== '' || $this->typeFilter !== '' || $this->statusFilter !== '' || $this->responsibilityFilter !== '';
        $rows = [];

        foreach ($nodes as $node) {
            $matches = $this->matchesFilter($node->unit, $responsibles);
            $childRows = $this->buildVisibleRows($node->children, $responsibles);

            if ($hasFilters) {
                if ($matches || $childRows !== []) {
                    $rows[] = [
                        'node' => $node,
                        'hasChildren' => $node->children !== [],
                        'isExpanded' => true,
                    ];
                    array_push($rows, ...$childRows);
                }
            } else {
                $isExpanded = in_array($node->unit->id, $this->expandedIds, true);
                $rows[] = [
                    'node' => $node,
                    'hasChildren' => $node->children !== [],
                    'isExpanded' => $isExpanded,
                ];
                if ($isExpanded && $childRows !== []) {
                    array_push($rows, ...$childRows);
                }
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, OrganizationalUnitResponsibleDTO>  $responsibles
     */
    private function matchesFilter(OrganizationalUnitDTO $unit, array $responsibles = []): bool
    {
        if (trim($this->search) !== '') {
            $needle = mb_strtolower(trim($this->search));
            $responsibleName = $responsibles[$unit->id]->employeeFullName ?? '';
            $haystack = mb_strtolower($unit->code.' '.$unit->name.' '.($unit->acronym ?? '').' '.$responsibleName);
            if (! str_contains($haystack, $needle)) {
                return false;
            }
        }

        if ($this->typeFilter !== '' && $unit->type !== $this->typeFilter) {
            return false;
        }

        if ($this->statusFilter !== '') {
            $expected = $this->statusFilter === '1';
            if ($unit->isActive !== $expected) {
                return false;
            }
        }

        if ($this->responsibilityFilter === 'missing' && isset($responsibles[$unit->id])) {
            return false;
        }

        if ($this->responsibilityFilter === 'assigned' && ! isset($responsibles[$unit->id])) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, array{id: int, label: string}>
     */
    private function flattenNodes(array $nodes): array
    {
        $items = [];
        foreach ($nodes as $node) {
            $prefix = str_repeat('— ', $node->depth);
            $items[] = [
                'id' => $node->unit->id,
                'label' => "{$prefix}{$node->unit->code} · {$node->unit->name}",
            ];
            if ($node->children !== []) {
                array_push($items, ...$this->flattenNodes($node->children));
            }
        }

        return $items;
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, OrganizationalUnitDTO>
     */
    private function findSiblings(array $nodes, ?int $parentId): array
    {
        if ($parentId === null) {
            return array_map(static fn (OrganizationalTreeNodeDTO $n): OrganizationalUnitDTO => $n->unit, $nodes);
        }

        foreach ($nodes as $node) {
            if ($node->unit->id === $parentId) {
                return array_map(static fn (OrganizationalTreeNodeDTO $n): OrganizationalUnitDTO => $n->unit, $node->children);
            }
            if ($node->children !== []) {
                $found = $this->findSiblings($node->children, $parentId);
                if ($found !== []) {
                    return $found;
                }
            }
        }

        return [];
    }
}
