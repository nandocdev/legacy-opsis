<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Resignation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Renuncia RIP Arts. 51-52: 15 días hábiles, silencio positivo a los 15d.
 * Marca is_active=false en lugar de DeleteEmployeeAction (baja administrativa).
 */
final class ProcessResignationAction
{
    public function request(int $employeeId, string $requestedAt, string $effectiveAt): Resignation
    {
        return DB::transaction(function () use ($employeeId, $requestedAt, $effectiveAt) {
            $req = Carbon::parse($requestedAt)->startOfDay();
            $eff = Carbon::parse($effectiveAt)->startOfDay();

            if ($req->diffInWeekdays($eff) < 15) {
                throw new AttendanceRuleException('Renuncia exige 15 días hábiles (Art. 52).');
            }

            return Resignation::create([
                'employee_id' => $employeeId,
                'requested_at' => $req->toDateString(),
                'effective_at' => $eff->toDateString(),
                'status' => 'pending',
            ]);
        });
    }

    public function resolve(string $resignationId, ?bool $accepted = null): Resignation
    {
        return DB::transaction(function () use ($resignationId, $accepted) {
            $resignation = Resignation::lockForUpdate()->findOrFail($resignationId);

            if ($resignation->status !== 'pending') {
                return $resignation;
            }

            // Silencio positivo: 15 días hábiles sin respuesta = aceptada.
            $deadline = $resignation->requested_at->copy()->addWeekdays(15);
            $tacit = $accepted === null && now()->greaterThanOrEqualTo($deadline);
            $isAccepted = $accepted ?? $tacit;

            if ($accepted === false) {
                $resignation->update(['status' => 'rejected', 'decided_at' => now()]);

                return $resignation->refresh();
            }

            if ($isAccepted || $tacit) {
                Employee::whereKey($resignation->employee_id)->update(['is_active' => false]);

                app(EndEmployeeOrganizationalAssignmentAction::class)->execute(
                    $resignation->employee_id,
                    $resignation->effective_at->toDateString()
                );

                $resignation->update([
                    'status' => $tacit ? 'tacit' : 'accepted',
                    'decided_at' => now(),
                ]);
            }

            return $resignation->refresh();
        });
    }
}
