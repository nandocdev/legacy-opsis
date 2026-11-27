<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Events;

readonly class EmployeeSupervisorChanged
{
    public function __construct(
        public int $employeeId,
        public int $previousSupervisorEmployeeId,
        public int $newSupervisorEmployeeId,
        public string $validFrom,
        public ?int $assignedBy,
    ) {}
}
