<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Events\LeaveRequestCreated;
use Illuminate\Support\Facades\DB;

final class CreateLeaveRequestAction
{
    /**
     * Crea una nueva solicitud de permiso de forma transaccional.
     * Adapta flujo existente: valida reglas RIP antes de persistir.
     *
     * @param  array{kinship_group?: int, is_first_marriage?: bool, dg_exception?: bool}  $context
     */
    public function execute(CreateLeaveRequestDTO $dto, int $userId, array $context = []): LeaveRequest
    {
        return DB::transaction(function () use ($dto, $userId, $context) {
            if (in_array(strtolower($dto->type), ['vacation', 'vacaciones'], true)) {
                app(ValidateVacationRequestAction::class)->execute($dto, $context);
            } else {
                app(ValidateLeaveRequestRulesAction::class)->execute($dto, $context);
            }

            $leave = LeaveRequest::create([
                'employee_id' => $dto->employeeId,
                'type' => $dto->type,
                'start_time' => $dto->startTime,
                'end_time' => $dto->endTime,
                'minutes' => $dto->minutes,
                'status' => 'pending',
                'reason' => $dto->reason,
            ]);

            // Disparar evento de dominio
            LeaveRequestCreated::dispatch($leave, $userId);

            return $leave;
        });
    }
}
