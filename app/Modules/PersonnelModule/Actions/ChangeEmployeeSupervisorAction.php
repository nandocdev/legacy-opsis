<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\Models\EmployeeSupervisor;

class ChangeEmployeeSupervisorAction
{
    public function __construct(
        private readonly AssignEmployeeSupervisorAction $assignAction,
    ) {}

    public function execute(AssignEmployeeSupervisorDTO $dto): EmployeeSupervisor
    {
        return $this->assignAction->execute($dto);
    }
}
