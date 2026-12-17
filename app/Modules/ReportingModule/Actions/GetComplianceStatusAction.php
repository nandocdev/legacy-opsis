<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Actions;

use App\Modules\OperationsModule\Actions\GenerateMonthlyAttendanceReportAction;
use App\Modules\PersonnelModule\Actions\RegisterTrainingAction;
use App\Modules\PersonnelModule\Models\DisciplinaryCase;
use App\Modules\WfmModule\Models\SickLeaveLedger;
use App\Modules\WfmModule\Models\VacationLedger;
use Carbon\Carbon;

/**
 * Estado de cumplimiento RIP por empleado (Art. 10 reporte mensual, Arts. 86-87 capacitación).
 * Agrega ledgers F2-F4 + reporte mensual F1 + sanciones F7. Solo lectura.
 *
 * @return array{employee_id: int, year: int, month: int, tardies: int, absences: int, unjustified_mandatory: int, sick_balance: float, vacation_balance: float, training_hours_year: float, training_compliant: bool, active_sanctions: int}
 */
final class GetComplianceStatusAction
{
    public function execute(int $employeeId, ?int $year = null, ?int $month = null): array
    {
        $now = Carbon::now();
        $year ??= (int) $now->year;
        $month ??= (int) $now->month;

        $monthly = app(GenerateMonthlyAttendanceReportAction::class)->execute($year, $month)
            ->firstWhere('employee_id', $employeeId) ?? [
                'tardies' => 0, 'absences' => 0, 'unjustified_mandatory' => 0, 'pending_compensation' => 0,
            ];

        $sick = (float) (SickLeaveLedger::where('employee_id', $employeeId)->where('year', $year)->value('consumed_days') !== null
            ? SickLeaveLedger::where('employee_id', $employeeId)->where('year', $year)->first()?->balance_days ?? 0
            : 0);

        $vacation = (float) (VacationLedger::where('employee_id', $employeeId)->first()?->balance_days ?? 0);

        $trainingHours = RegisterTrainingAction::yearlyHours($employeeId, $year);

        $activeSanctions = DisciplinaryCase::where('employee_id', $employeeId)
            ->where('in_record', true)
            ->whereIn('status', ['open', 'firm'])
            ->count();

        return [
            'employee_id' => $employeeId,
            'year' => $year,
            'month' => $month,
            'tardies' => (int) ($monthly['tardies'] ?? 0),
            'absences' => (int) ($monthly['absences'] ?? 0),
            'unjustified_mandatory' => (int) ($monthly['unjustified_mandatory'] ?? 0),
            'sick_balance' => $sick,
            'vacation_balance' => $vacation,
            'training_hours_year' => $trainingHours,
            'training_compliant' => $trainingHours >= 40,
            'active_sanctions' => $activeSanctions,
        ];
    }
}
