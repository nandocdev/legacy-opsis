<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Actions;

use App\Modules\OperationsModule\Models\AttendanceIncident;
use Illuminate\Support\Collection;

/**
 * Reporte mensual consolidado RIP Art. 10.
 * Genera detalle de tardanzas/ausencias para oficina de personal (días 1-5).
 */
final class GenerateMonthlyAttendanceReportAction
{
    /**
     * @return Collection<int, array{employee_id: int, tardies: int, absences: int, unjustified_mandatory: int, pending_compensation: int}>
     */
    public function execute(int $year, int $month): Collection
    {
        return AttendanceIncident::with('type')
            ->whereYear('incident_date', $year)
            ->whereMonth('incident_date', $month)
            ->get()
            ->groupBy('employee_id')
            ->map(fn ($incidents, $employeeId) => [
                'employee_id' => (int) $employeeId,
                'tardies' => $incidents->where(fn ($i) => $i->type?->code === 'LATE')->count(),
                'absences' => $incidents->where(fn ($i) => $i->type?->code === 'ABSENT')->count(),
                'unjustified_mandatory' => $incidents->where('status', 'unjustified_mandatory')->count(),
                'pending_compensation' => $incidents->where('requires_compensation', true)->whereNull('compensated_at')->count(),
            ])
            ->values();
    }
}
