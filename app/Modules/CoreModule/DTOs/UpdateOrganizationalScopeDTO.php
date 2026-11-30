<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\DTOs;

readonly class UpdateOrganizationalScopeDTO
{
    public function __construct(
        public bool $includeDescendants,
        public string $validFrom,
        public ?string $validUntil = null,
        public ?string $reason = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            includeDescendants: (bool) ($data['include_descendants'] ?? false),
            validFrom: (string) $data['valid_from'],
            validUntil: isset($data['valid_until']) && $data['valid_until'] !== '' ? (string) $data['valid_until'] : null,
            reason: isset($data['reason']) && $data['reason'] !== '' ? trim((string) $data['reason']) : null,
        );
    }
}
