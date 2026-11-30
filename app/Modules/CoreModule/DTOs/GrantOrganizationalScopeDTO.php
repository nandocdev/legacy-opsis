<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\DTOs;

readonly class GrantOrganizationalScopeDTO
{
    public function __construct(
        public int $userId,
        public int $organizationalUnitId,
        public bool $includeDescendants,
        public string $validFrom,
        public ?string $validUntil = null,
        public ?int $grantedBy = null,
        public ?string $reason = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],
            organizationalUnitId: (int) $data['organizational_unit_id'],
            includeDescendants: (bool) ($data['include_descendants'] ?? false),
            validFrom: (string) ($data['valid_from'] ?? now()->toDateString()),
            validUntil: isset($data['valid_until']) && $data['valid_until'] !== '' ? (string) $data['valid_until'] : null,
            grantedBy: isset($data['granted_by']) ? (int) $data['granted_by'] : null,
            reason: isset($data['reason']) && $data['reason'] !== '' ? trim((string) $data['reason']) : null,
        );
    }
}
