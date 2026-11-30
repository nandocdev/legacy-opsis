<?php

declare(strict_types=1);

namespace App\Shared\Contracts\AccessControl;

use App\Shared\DTOs\AccessControl\OrganizationalAccessContextDTO;
use App\Shared\DTOs\AccessControl\UserOrganizationalScopeDTO;

interface OrganizationalScopeQueryInterface
{
    /**
     * @return array<int, UserOrganizationalScopeDTO>
     */
    public function getUserScopes(int $userId, bool $onlyActive = true): array;

    /**
     * @return array<int, int>
     */
    public function getAccessibleUnitIds(int $userId, ?string $globalPermission = null, ?string $asOfDate = null): array;

    public function hasAccessToUnit(int $userId, int $unitId, ?string $globalPermission = null, ?string $asOfDate = null): bool;

    public function hasGlobalAccess(int $userId, ?string $globalPermission = null): bool;

    public function resolveContext(int $userId, ?string $globalPermission = null, ?string $asOfDate = null): OrganizationalAccessContextDTO;
}
