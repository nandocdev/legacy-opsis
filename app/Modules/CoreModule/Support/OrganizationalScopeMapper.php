<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Support;

use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Shared\DTOs\AccessControl\UserOrganizationalScopeDTO;

class OrganizationalScopeMapper
{
    public static function toDTO(UserOrganizationalScope $scope, ?string $asOfDate = null): UserOrganizationalScopeDTO
    {
        $date = $asOfDate ?? now()->toDateString();
        $from = $scope->valid_from->toDateString();
        $until = $scope->valid_until?->toDateString();

        $effective = $scope->revoked_at === null
            && $from <= $date
            && ($until === null || $until >= $date);

        return new UserOrganizationalScopeDTO(
            id: (int) $scope->id,
            userId: (int) $scope->user_id,
            organizationalUnitId: (int) $scope->organizational_unit_id,
            includeDescendants: (bool) $scope->include_descendants,
            validFrom: $from,
            validUntil: $until,
            grantedBy: $scope->granted_by !== null ? (int) $scope->granted_by : null,
            revokedBy: $scope->revoked_by !== null ? (int) $scope->revoked_by : null,
            revokedAt: $scope->revoked_at?->toDateTimeString(),
            reason: $scope->reason,
            isCurrentlyEffective: $effective,
        );
    }
}
