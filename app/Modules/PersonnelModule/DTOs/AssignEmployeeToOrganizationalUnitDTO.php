<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\DTOs;

readonly class AssignEmployeeToOrganizationalUnitDTO
{
    public function __construct(
        public int $employeeId,
        public int $organizationalUnitId,
        public string $validFrom,
        public ?int $assignedBy = null,
        public ?string $reason = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            employeeId: (int) $data['employee_id'],
            organizationalUnitId: (int) $data['organizational_unit_id'],
            validFrom: (string) ($data['valid_from'] ?? now()->toDateString()),
            assignedBy: isset($data['assigned_by']) ? (int) $data['assigned_by'] : null,
            reason: isset($data['reason']) && $data['reason'] !== '' ? (string) $data['reason'] : null,
        );
    }
}
