<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\RotationRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rotación RIP Art. 49: 6m + prórroga 6m, aviso 5d hábiles.
 * Ejecución delegada a TransferEmployeeAction.
 */
final class RegisterRotationAction
{
    public function start(int $employeeId, int $unitId, string $startAt, string $endAt): RotationRecord
    {
        return DB::transaction(function () use ($employeeId, $unitId, $startAt, $endAt) {
            $start = Carbon::parse($startAt)->startOfDay();
            $end = Carbon::parse($endAt)->startOfDay();

            if ($start->diffInWeekdays(now()) < 5 && $start->greaterThan(now())) {
                throw new AttendanceRuleException('Rotación exige aviso ≥5 días hábiles (Art. 49).');
            }

            if ($start->diffInMonths($end) > 6 || ($start->diffInDays($end) > 186)) {
                throw new AttendanceRuleException('Rotación inicial máx 6 meses (Art. 49).');
            }

            app(TransferEmployeeAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
                employeeId: $employeeId, organizationalUnitId: $unitId,
                validFrom: $start->toDateString(), assignedBy: null, reason: 'rotación Art.49',
            ));

            return RotationRecord::create([
                'employee_id' => $employeeId,
                'organizational_unit_id' => $unitId,
                'start_at' => $start->toDateString(),
                'end_at' => $end->toDateString(),
            ]);
        });
    }

    public function extend(string $rotationId, string $newEndAt): RotationRecord
    {
        return DB::transaction(function () use ($rotationId, $newEndAt) {
            $rotation = RotationRecord::lockForUpdate()->findOrFail($rotationId);

            if ($rotation->extended) {
                throw new AttendanceRuleException('Prórroga única ya usada; formalizar traslado (Art. 49).');
            }

            $newEnd = Carbon::parse($newEndAt)->startOfDay();
            if ($rotation->start_at->diffInMonths($newEnd) > 12) {
                throw new AttendanceRuleException('Rotación total máx 1 año (Art. 49).');
            }

            $rotation->update(['end_at' => $newEnd->toDateString(), 'extended' => true]);

            return $rotation->refresh();
        });
    }
}
