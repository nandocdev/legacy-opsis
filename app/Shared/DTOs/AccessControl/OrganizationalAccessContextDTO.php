<?php

declare(strict_types=1);

namespace App\Shared\DTOs\AccessControl;

readonly class OrganizationalAccessContextDTO
{
    /**
     * @param  array<int, int>  $accessibleUnitIds
     */
    public function __construct(
        public int $userId,
        public bool $isActiveUser,
        public bool $hasGlobalAccess,
        public array $accessibleUnitIds,
    ) {}

    public function allowsAll(): bool
    {
        return $this->isActiveUser && $this->hasGlobalAccess;
    }

    public function allowsUnit(int $unitId): bool
    {
        if (! $this->isActiveUser) {
            return false;
        }

        if ($this->hasGlobalAccess) {
            return true;
        }

        return in_array($unitId, $this->accessibleUnitIds, true);
    }
}
