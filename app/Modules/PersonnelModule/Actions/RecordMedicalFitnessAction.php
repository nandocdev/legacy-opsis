<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\MedicalFitness;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aptitud laboral RIP Arts. 22.38, 28.10: aptitud ≤6m post-ingreso, renovación anual.
 */
final class RecordMedicalFitnessAction
{
    public function execute(int $employeeId, string $type, string $evaluatedAt, bool $fit): MedicalFitness
    {
        return DB::transaction(function () use ($employeeId, $type, $evaluatedAt, $fit) {
            $eval = Carbon::parse($evaluatedAt)->startOfDay();
            $employee = Employee::findOrFail($employeeId);

            if ($type === 'aptitud' && $employee->hire_date) {
                $hire = Carbon::parse($employee->hire_date)->startOfDay();
                if ($eval->diffInMonths($hire) > 6) {
                    throw new AttendanceRuleException('Aptitud inicial ≤6 meses post-ingreso (Art. 28.10).');
                }
            }

            $nextDue = $type === 'anual' ? $eval->copy()->addYear()->toDateString() : null;

            return MedicalFitness::create([
                'employee_id' => $employeeId,
                'type' => $type,
                'evaluated_at' => $eval->toDateString(),
                'fit' => $fit,
                'next_due_at' => $nextDue,
            ]);
        });
    }
}
