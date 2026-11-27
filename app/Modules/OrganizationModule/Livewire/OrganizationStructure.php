<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Livewire;

use App\Modules\OrganizationModule\Actions\ActivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\MoveOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\ReorderOrganizationalUnitsAction;
use App\Modules\OrganizationModule\Actions\UpdateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\DTOs\UpdateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Livewire\Forms\OrganizationalUnitForm;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Queries\GetOrganizationalTreeQuery;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;
use Livewire\Component;

class OrganizationStructure extends Component
{
    public OrganizationalUnitForm $form;

    public string $search = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    /** @var array<int, int> */
    public array $expandedIds = [];

    public bool $showUnitModal = false;

    public ?int $editingUnitId = null;

    public bool $showMoveModal = false;

    public ?int $movingUnitId = null;

    public ?int $targetParentId = null;

    public string $errorMessage = '';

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
        $this->form->reset();
        $this->form->parent_id = $parentId;
        $this->form->type = $parentId === null
            ? OrganizationalUnitType::Directorate->value
            : OrganizationalUnitType::Unit->value;
        $this->form->is_active = true;
        $this->showUnitModal = true;
    }

    public function openEditModal(int $unitId, OrganizationalUnitLookupInterface $lookup): void
    {
        $unit = OrganizationalUnit::query()->findOrFail($unitId);
        $this->authorize('update', $unit);

        $dto = $lookup->findById($unitId);
        if ($dto === null) {
            return;
        }

        $this->resetValidation();
        $this->errorMessage = '';
        $this->editingUnitId = $dto->id;
        $this->form->parent_id = $dto->parentId;
        $this->form->code = $dto->code;
        $this->form->name = $dto->name;
        $this->form->acronym = $dto->acronym ?? '';
        $this->form->type = $dto->type;
        $this->form->description = $dto->description ?? '';
        $this->form->sort_order = $dto->sortOrder;
        $this->form->is_active = $dto->isActive;
        $this->showUnitModal = true;
    }

    public function saveUnit(
        CreateOrganizationalUnitAction $createAction,
        UpdateOrganizationalUnitAction $updateAction,
    ): void {
        $this->errorMessage = '';

        if ($this->editingUnitId === null) {
            $this->authorize('create', OrganizationalUnit::class);
        } else {
            $unit = OrganizationalUnit::query()->findOrFail($this->editingUnitId);
            $this->authorize('update', $unit);
        }

        $this->form->validate();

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
                if ($created->parent_id !== null && ! in_array((int) $created->parent_id, $this->expandedIds, true)) {
                    $this->expandedIds[] = (int) $created->parent_id;
                }
                session()->flash('success', 'Unidad organizacional creada exitosamente.');
            } else {
                $updateAction->execute($this->editingUnitId, UpdateOrganizationalUnitDTO::fromArray([
                    'code' => $this->form->code,
                    'name' => $this->form->name,
                    'acronym' => $this->form->acronym,
                    'type' => $this->form->type,
                    'description' => $this->form->description,
                    'sort_order' => $this->form->sort_order,
                ]));
                session()->flash('success', 'Unidad organizacional actualizada exitosamente.');
            }

            $this->showUnitModal = false;
            $this->editingUnitId = null;
        } catch (OrganizationalUnitHierarchyException $e) {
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

    public function render(GetOrganizationalTreeQuery $treeQuery)
    {
        $tree = $treeQuery->execute();
        $flatUnits = $this->flattenNodes($tree->roots);
        $visibleRows = $this->buildVisibleRows($tree->roots);

        return view('organization::livewire.organization-structure', [
            'visibleRows' => $visibleRows,
            'flatUnits' => $flatUnits,
            'totalUnits' => $tree->totalUnits,
            'typeOptions' => OrganizationalUnitType::options(),
        ]);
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
     * @return array<int, array{node: OrganizationalTreeNodeDTO, hasChildren: bool, isExpanded: bool}>
     */
    private function buildVisibleRows(array $nodes): array
    {
        $hasFilters = trim($this->search) !== '' || $this->typeFilter !== '' || $this->statusFilter !== '';
        $rows = [];

        foreach ($nodes as $node) {
            $matches = $this->matchesFilter($node->unit);
            $childRows = $this->buildVisibleRows($node->children);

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

    private function matchesFilter(OrganizationalUnitDTO $unit): bool
    {
        if (trim($this->search) !== '') {
            $needle = mb_strtolower(trim($this->search));
            $haystack = mb_strtolower($unit->code.' '.$unit->name.' '.($unit->acronym ?? ''));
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
