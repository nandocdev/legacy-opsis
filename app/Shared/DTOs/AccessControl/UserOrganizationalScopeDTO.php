<?php

declare(strict_types=1);

namespace App\Shared\DTOs\AccessControl;

readonly class UserOrganizationalScopeDTO
{
    public function __construct(
        public int $id,
        public int $userId,
        public int $organizationalUnitId,
        public bool $includeDescendants,
        public string $validFrom,
        public ?string $validUntil,
        public ?int $grantedBy,
        public ?int $revokedBy,
        public ?string $revokedAt,
        public ?string $reason,
        public bool $isCurrentlyEffective,
    ) {}
}
