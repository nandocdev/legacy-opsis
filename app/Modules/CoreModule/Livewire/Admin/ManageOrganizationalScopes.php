<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Livewire\Admin;

use App\Modules\CoreModule\Actions\GrantOrganizationalScopeAction;
use App\Modules\CoreModule\Actions\RevokeOrganizationalScopeAction;
use App\Modules\CoreModule\Actions\UpdateOrganizationalScopeAction;
use App\Modules\CoreModule\DTOs\GrantOrganizationalScopeDTO;
use App\Modules\CoreModule\DTOs\UpdateOrganizationalScopeDTO;
use App\Modules\CoreModule\Exceptions\OrganizationalScopeException;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\CoreModule\Queries\GetUserOrganizationalScopesQuery;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ManageOrganizationalScopes extends Component
{
    public string $search = '';

    public ?int $selectedUserId = null;

    public ?int $organizationalUnitId = null;

    public bool $includeDescendants = true;

    public string $validFrom = '';

    public ?string $validUntil = null;

    public string $reason = '';

    public ?int $editingScopeId = null;

    public string $errorMessage = '';

    public function mount(): void
    {
        $this->authorize('viewAny', UserOrganizationalScope::class);
        $this->validFrom = now()->toDateString();
    }

    public function selectUser(int $userId): void
    {
        $this->authorize('viewAny', UserOrganizationalScope::class);
        User::query()->findOrFail($userId);
        $this->selectedUserId = $userId;
        $this->resetFormState();
    }

    public function editScope(int $scopeId): void
    {
        $scope = UserOrganizationalScope::query()->findOrFail($scopeId);
        $this->authorize('update', $scope);

        $this->editingScopeId = $scope->id;
        $this->selectedUserId = $scope->user_id;
        $this->organizationalUnitId = $scope->organizational_unit_id;
        $this->includeDescendants = (bool) $scope->include_descendants;
        $this->validFrom = $scope->valid_from->toDateString();
        $this->validUntil = $scope->valid_until?->toDateString();
        $this->reason = $scope->reason ?? '';
        $this->errorMessage = '';
    }

    public function cancelEdit(): void
    {
        $this->resetFormState();
    }

    public function saveScope(
        GrantOrganizationalScopeAction $grantAction,
        UpdateOrganizationalScopeAction $updateAction,
    ): void {
        if ($this->selectedUserId === null) {
            return;
        }

        $this->errorMessage = '';

        if ($this->editingScopeId === null) {
            $this->authorize('create', UserOrganizationalScope::class);

            $this->validate([
                'organizationalUnitId' => ['required', 'integer'],
                'includeDescendants' => ['boolean'],
                'validFrom' => ['required', 'date'],
                'validUntil' => ['nullable', 'date'],
                'reason' => ['nullable', 'string', 'max:500'],
            ]);

            try {
                $grantAction->execute(GrantOrganizationalScopeDTO::fromArray([
                    'user_id' => $this->selectedUserId,
                    'organizational_unit_id' => $this->organizationalUnitId,
                    'include_descendants' => $this->includeDescendants,
                    'valid_from' => $this->validFrom,
                    'valid_until' => $this->validUntil,
                    'granted_by' => Auth::id(),
                    'reason' => $this->reason,
                ]));

                $this->resetFormState();
                session()->flash('success', 'Ámbito organizacional concedido.');
            } catch (OrganizationalScopeException $e) {
                $this->errorMessage = $e->getMessage();
            }
        } else {
            $scope = UserOrganizationalScope::query()->findOrFail($this->editingScopeId);
            $this->authorize('update', $scope);

            $this->validate([
                'includeDescendants' => ['boolean'],
                'validFrom' => ['required', 'date'],
                'validUntil' => ['nullable', 'date'],
                'reason' => ['nullable', 'string', 'max:500'],
            ]);

            try {
                $updateAction->execute($this->editingScopeId, UpdateOrganizationalScopeDTO::fromArray([
                    'include_descendants' => $this->includeDescendants,
                    'valid_from' => $this->validFrom,
                    'valid_until' => $this->validUntil,
                    'reason' => $this->reason,
                ]));

                $this->resetFormState();
                session()->flash('success', 'Ámbito organizacional actualizado.');
            } catch (OrganizationalScopeException $e) {
                $this->errorMessage = $e->getMessage();
            }
        }
    }

    public function revokeScope(int $scopeId, RevokeOrganizationalScopeAction $revokeAction): void
    {
        $scope = UserOrganizationalScope::query()->findOrFail($scopeId);
        $this->authorize('delete', $scope);
        $this->errorMessage = '';

        $revokeAction->execute($scopeId, Auth::id(), 'Revocado desde administración');
        session()->flash('success', 'Ámbito organizacional revocado.');
    }

    public function render(
        OrganizationalStructureQueryInterface $structureQuery,
        GetUserOrganizationalScopesQuery $userScopesQuery,
        OrganizationalScopeQueryInterface $scopeResolver,
    ) {
        $users = User::query()
            ->when(trim($this->search) !== '', function ($q): void {
                $needle = '%'.trim($this->search).'%';
                $q->where(static function ($sub) use ($needle): void {
                    $sub->where('name', 'ilike', $needle)
                        ->orWhere('email', 'ilike', $needle);
                });
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'email']);

        $tree = $structureQuery->getTree(true);
        $units = $this->flattenTree($tree->roots);
        $unitLabels = [];
        foreach ($units as $unit) {
            $unitLabels[$unit['id']] = $unit['label'];
        }

        $scopes = $this->selectedUserId !== null
            ? $userScopesQuery->execute($this->selectedUserId, false)
            : [];

        $context = $this->selectedUserId !== null
            ? $scopeResolver->resolveContext($this->selectedUserId)
            : null;

        return view('core::livewire.admin.manage-organizational-scopes', [
            'users' => $users,
            'units' => $units,
            'unitLabels' => $unitLabels,
            'scopes' => $scopes,
            'context' => $context,
        ]);
    }

    private function resetFormState(): void
    {
        $this->editingScopeId = null;
        $this->organizationalUnitId = null;
        $this->includeDescendants = true;
        $this->validFrom = now()->toDateString();
        $this->validUntil = null;
        $this->reason = '';
        $this->errorMessage = '';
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
