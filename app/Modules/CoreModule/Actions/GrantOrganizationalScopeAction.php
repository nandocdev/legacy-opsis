<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Actions;

use App\Modules\CoreModule\DTOs\GrantOrganizationalScopeDTO;
use App\Modules\CoreModule\Exceptions\OrganizationalScopeException;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use Illuminate\Support\Facades\DB;

class GrantOrganizationalScopeAction
{
    public function __construct(
        private readonly OrganizationalUnitLookupInterface $unitLookup,
    ) {}

    public function execute(GrantOrganizationalScopeDTO $dto): UserOrganizationalScope
    {
        if ($dto->validUntil !== null && $dto->validUntil < $dto->validFrom) {
            throw OrganizationalScopeException::invalidDateRange($dto->validFrom, $dto->validUntil);
        }

        $unit = $this->unitLookup->findById($dto->organizationalUnitId);
        if ($unit === null) {
            throw OrganizationalScopeException::unitNotFound($dto->organizationalUnitId);
        }

        if (! $unit->isActive) {
            throw OrganizationalScopeException::inactiveUnit($dto->organizationalUnitId);
        }

        return DB::transaction(function () use ($dto): UserOrganizationalScope {
            User::query()->findOrFail($dto->userId);

            return UserOrganizationalScope::query()->create([
                'user_id' => $dto->userId,
                'organizational_unit_id' => $dto->organizationalUnitId,
                'include_descendants' => $dto->includeDescendants,
                'valid_from' => $dto->validFrom,
                'valid_until' => $dto->validUntil,
                'granted_by' => $dto->grantedBy,
                'reason' => $dto->reason,
            ]);
        });
    }
}
