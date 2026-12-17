<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\Exceptions\PersonnelDomainException;
use App\Modules\PersonnelModule\Models\EmployeeOrganizationalAssignment;
use App\Modules\PersonnelModule\Models\KinshipDeclaration;
use Illuminate\Support\Facades\DB;

/**
 * Control de nepotismo RIP Arts. 108-109.
 * Bloquea misma unidad o relación supervisión/fiscalización (3º consang / 2º afin).
 */
final class CheckNepotismAction
{
    public function execute(int $employeeId, int $targetOrganizationalUnitId): void
    {
        $relations = KinshipDeclaration::where('declarant_employee_id', $employeeId)
            ->where(function ($q): void {
                $q->where(function ($qq): void {
                    $qq->where('relationship_type', 'consanguinidad')->where('degree', '<=', 3);
                })->orWhere(function ($qq): void {
                    $qq->where('relationship_type', 'afinidad')->where('degree', '<=', 2);
                });
            })
            ->whereNotNull('related_employee_id')
            ->get();

        if ($relations->isEmpty()) {
            return;
        }

        $relatedIds = $relations->pluck('related_employee_id')->all();

        $conflict = EmployeeOrganizationalAssignment::whereIn('employee_id', $relatedIds)
            ->whereNull('valid_until')
            ->where('organizational_unit_id', $targetOrganizationalUnitId)
            ->exists();

        if ($conflict) {
            throw new PersonnelDomainException('Nepotismo: pariente en misma unidad o línea de control (Arts. 108-109).');
        }
    }

    public function approverHasImpediment(int $approverEmployeeId, int $requesterEmployeeId): bool
    {
        return KinshipDeclaration::where(function ($q) use ($approverEmployeeId, $requesterEmployeeId): void {
            $q->where('declarant_employee_id', $approverEmployeeId)->where('related_employee_id', $requesterEmployeeId);
        })->orWhere(function ($q) use ($approverEmployeeId, $requesterEmployeeId): void {
            $q->where('declarant_employee_id', $requesterEmployeeId)->where('related_employee_id', $approverEmployeeId);
        })->where(function ($q): void {
            // Impedimento Art. 107/22.29: hasta 4º consang / 2º afin.
            $q->where(function ($qq): void {
                $qq->where('relationship_type', 'consanguinidad')->where('degree', '<=', 4);
            })->orWhere(function ($qq): void {
                $qq->where('relationship_type', 'afinidad')->where('degree', '<=', 2);
            });
        })->exists();
    }

    public function assertNoImpediment(int $approverEmployeeId, int $requesterEmployeeId): void
    {
        if ($this->approverHasImpediment($approverEmployeeId, $requesterEmployeeId)) {
            throw new PersonnelDomainException('Impedimento por vínculo de parentesco (Art. 107): reasignar aprobación.');
        }

        // Regla dura adicional: supervisor directo no aprueba acto propio de su supervisado pariente.
        $isSupervisor = DB::table('employee_supervisors')
            ->where('supervisor_employee_id', $approverEmployeeId)
            ->where('employee_id', $requesterEmployeeId)
            ->whereNull('valid_until')
            ->exists();

        if ($isSupervisor) {
            $hasAnyKinship = KinshipDeclaration::where('declarant_employee_id', $approverEmployeeId)
                ->where('related_employee_id', $requesterEmployeeId)
                ->exists();

            if ($hasAnyKinship) {
                throw new PersonnelDomainException('Supervisor con vínculo: aprobación bloqueada (Arts. 108-109).');
            }
        }
    }
}
