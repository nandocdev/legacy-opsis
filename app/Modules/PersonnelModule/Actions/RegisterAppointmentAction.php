<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\EmployeeAppointment;
use App\Modules\PersonnelModule\Models\MedicalFitness;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Nombramiento RIP Arts. 35-41 + aptitud Arts. 22.37-38.
 * Definido ≤1 año; libre nombramiento sin estabilidad; preocupacional previa al ingreso.
 */
final class RegisterAppointmentAction
{
    public function execute(int $employeeId, string $type, string $startAt, ?string $endAt = null, bool $hasStability = false): EmployeeAppointment
    {
        return DB::transaction(function () use ($employeeId, $type, $startAt, $endAt, $hasStability) {
            $start = Carbon::parse($startAt)->startOfDay();
            $end = $endAt ? Carbon::parse($endAt)->startOfDay() : null;

            if ($type === 'definido' && $end && $start->diffInDays($end) > 365) {
                throw new AttendanceRuleException('Contrato definido máx 1 año (Art. 40).');
            }

            if ($type === 'libre_nombramiento' && $hasStability) {
                throw new AttendanceRuleException('Libre nombramiento sin estabilidad (Art. 41).');
            }

            // Preocupacional previa al ingreso.
            $pre = MedicalFitness::where('employee_id', $employeeId)
                ->where('type', 'preocupacional')
                ->where('fit', true)
                ->whereDate('evaluated_at', '<=', $start->toDateString())
                ->exists();

            if (! $pre) {
                throw new AttendanceRuleException('Exige evaluación preocupacional previa (Art. 29).');
            }

            return EmployeeAppointment::create([
                'employee_id' => $employeeId,
                'type' => $type,
                'start_at' => $start->toDateString(),
                'end_at' => $end?->toDateString(),
                'has_stability' => $hasStability,
            ]);
        });
    }
}
