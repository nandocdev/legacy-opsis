<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Queries;

use App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface;

class CheckOrganizationalAccessQuery
{
    public function __construct(
        private readonly OrganizationalScopeQueryInterface $scopeQuery,
    ) {}

    public function execute(int $userId, int $unitId, ?string $globalPermission = null, ?string $asOfDate = null): bool
    {
        return $this->scopeQuery->hasAccessToUnit($userId, $unitId, $globalPermission, $asOfDate);
    }
}
