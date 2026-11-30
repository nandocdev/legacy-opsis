<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Queries;

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;

class GetAccessibleOrganizationalUnitsQuery
{
    public function __construct(
        private readonly OrganizationalStructureQueryInterface $structureQuery,
        private readonly OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    /**
     * @return array<int, int>
     */
    public function execute(int $userId, ?string $asOfDate = null): array
    {
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return [];
        }

        $scopes = UserOrganizationalScope::query()
            ->where('user_id', $userId)
            ->activeAt($asOfDate)
            ->get();

        if ($scopes->isEmpty()) {
            return [];
        }

        $unitIds = [];

        foreach ($scopes as $scope) {
            $unitId = (int) $scope->organizational_unit_id;
            if (! $this->unitLookup->existsActive($unitId)) {
                continue;
            }

            $unitIds[] = $unitId;

            if ($scope->include_descendants) {
                $descendantIds = $this->structureQuery->getDescendantIds($unitId, true);
                array_push($unitIds, ...$descendantIds);
            }
        }

        return array_values(array_unique(array_map('intval', $unitIds)));
    }
}
