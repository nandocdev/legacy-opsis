<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Queries;

use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\CoreModule\Support\OrganizationalScopeMapper;
use App\Shared\DTOs\AccessControl\UserOrganizationalScopeDTO;

class GetUserOrganizationalScopesQuery
{
    /**
     * @return array<int, UserOrganizationalScopeDTO>
     */
    public function execute(int $userId, bool $onlyActive = true, ?string $asOfDate = null): array
    {
        return UserOrganizationalScope::query()
            ->where('user_id', $userId)
            ->when($onlyActive, static fn ($q) => $q->activeAt($asOfDate))
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (UserOrganizationalScope $scope): UserOrganizationalScopeDTO => OrganizationalScopeMapper::toDTO($scope, $asOfDate))
            ->all();
    }
}
