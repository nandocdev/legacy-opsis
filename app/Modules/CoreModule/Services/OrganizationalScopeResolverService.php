<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Services;

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Queries\GetAccessibleOrganizationalUnitsQuery;
use App\Modules\CoreModule\Queries\GetUserOrganizationalScopesQuery;
use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\DTOs\AccessControl\OrganizationalAccessContextDTO;
use App\Shared\DTOs\AccessControl\UserOrganizationalScopeDTO;
use App\Shared\DTOs\Organization\OrganizationalTreeNodeDTO;

class OrganizationalScopeResolverService implements OrganizationalScopeQueryInterface
{
    public function __construct(
        private readonly GetUserOrganizationalScopesQuery $userScopesQuery,
        private readonly GetAccessibleOrganizationalUnitsQuery $accessibleUnitsQuery,
        private readonly OrganizationalUnitLookupInterface $unitLookup,
        private readonly OrganizationalStructureQueryInterface $structureQuery,
    ) {}

    /**
     * @return array<int, UserOrganizationalScopeDTO>
     */
    public function getUserScopes(int $userId, bool $onlyActive = true): array
    {
        return $this->userScopesQuery->execute($userId, $onlyActive);
    }

    /**
     * @return array<int, int>
     */
    public function getAccessibleUnitIds(int $userId, ?string $globalPermission = null, ?string $asOfDate = null): array
    {
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return [];
        }

        if ($this->hasGlobalAccess($userId, $globalPermission)) {
            return $this->collectTreeIds($this->structureQuery->getTree(true)->roots);
        }

        return $this->accessibleUnitsQuery->execute($userId, $asOfDate);
    }

    /**
     * @param  array<int, OrganizationalTreeNodeDTO>  $nodes
     * @return array<int, int>
     */
    private function collectTreeIds(array $nodes): array
    {
        $ids = [];
        foreach ($nodes as $node) {
            $ids[] = $node->unit->id;
            if ($node->children !== []) {
                array_push($ids, ...$this->collectTreeIds($node->children));
            }
        }

        return $ids;
    }

    public function hasAccessToUnit(int $userId, int $unitId, ?string $globalPermission = null, ?string $asOfDate = null): bool
    {
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if (! $this->unitLookup->existsActive($unitId)) {
            return false;
        }

        if ($this->hasGlobalAccess($userId, $globalPermission)) {
            return true;
        }

        return in_array($unitId, $this->accessibleUnitsQuery->execute($userId, $asOfDate), true);
    }

    public function hasGlobalAccess(int $userId, ?string $globalPermission = null): bool
    {
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($globalPermission !== null && $user->can($globalPermission)) {
            return true;
        }

        return false;
    }

    public function resolveContext(int $userId, ?string $globalPermission = null, ?string $asOfDate = null): OrganizationalAccessContextDTO
    {
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return new OrganizationalAccessContextDTO(
                userId: $userId,
                isActiveUser: false,
                hasGlobalAccess: false,
                accessibleUnitIds: [],
            );
        }

        $isGlobal = $this->hasGlobalAccess($userId, $globalPermission);

        return new OrganizationalAccessContextDTO(
            userId: $userId,
            isActiveUser: true,
            hasGlobalAccess: $isGlobal,
            accessibleUnitIds: $isGlobal ? [] : $this->accessibleUnitsQuery->execute($userId, $asOfDate),
        );
    }
}
