<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Events;

readonly class EmployeeSupervisorRemoved
{
    public function __construct(
        public int $employeeId,
        public int $previousSupervisorEmployeeId,
        public string $validUntil,
        public ?int $assignedBy,
    ) {}
}
