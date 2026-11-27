<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Events;

readonly class EmployeeSupervisorAssigned
{
    public function __construct(
        public int $employeeId,
        public int $supervisorEmployeeId,
        public string $validFrom,
        public ?int $assignedBy,
    ) {}
}
