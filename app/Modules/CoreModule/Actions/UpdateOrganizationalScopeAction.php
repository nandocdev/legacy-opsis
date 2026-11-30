<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Actions;

use App\Modules\CoreModule\DTOs\UpdateOrganizationalScopeDTO;
use App\Modules\CoreModule\Exceptions\OrganizationalScopeException;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use Illuminate\Support\Facades\DB;

class UpdateOrganizationalScopeAction
{
    public function execute(int $scopeId, UpdateOrganizationalScopeDTO $dto): UserOrganizationalScope
    {
        if ($dto->validUntil !== null && $dto->validUntil < $dto->validFrom) {
            throw OrganizationalScopeException::invalidDateRange($dto->validFrom, $dto->validUntil);
        }

        return DB::transaction(function () use ($scopeId, $dto): UserOrganizationalScope {
            $scope = UserOrganizationalScope::query()->lockForUpdate()->findOrFail($scopeId);

            if ($scope->revoked_at !== null) {
                throw OrganizationalScopeException::alreadyRevoked($scopeId);
            }

            $scope->update([
                'include_descendants' => $dto->includeDescendants,
                'valid_from' => $dto->validFrom,
                'valid_until' => $dto->validUntil,
                'reason' => $dto->reason,
            ]);

            return $scope;
        });
    }
}
