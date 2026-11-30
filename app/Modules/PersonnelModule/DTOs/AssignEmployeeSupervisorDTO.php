<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\DTOs;

readonly class AssignEmployeeSupervisorDTO
{
    public function __construct(
        public int $employeeId,
        public int $supervisorEmployeeId,
        public string $validFrom,
        public ?int $assignedBy = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            employeeId: (int) $data['employee_id'],
            supervisorEmployeeId: (int) $data['supervisor_employee_id'],
            validFrom: (string) ($data['valid_from'] ?? now()->toDateString()),
            assignedBy: isset($data['assigned_by']) ? (int) $data['assigned_by'] : null,
        );
    }
}
