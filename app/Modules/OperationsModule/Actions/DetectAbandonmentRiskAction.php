<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Actions;

use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\IncidentType;
use App\Modules\WfmModule\Models\OperationalSetting;
use Carbon\Carbon;

/**
 * Detección de riesgo de abandono RIP Arts. 15 y 136.1-136.2.
 *
 * - >3 días consecutivos injustificados = abandono (Art. 15/136.1).
 * - >4 lunes/viernes (o adyacentes a feriado/libre) en 12m = destitución (Art. 136.2).
 */
final class DetectAbandonmentRiskAction
{
    /**
     * @return array{is_abandonment: bool, consecutive_absences: int, monday_friday_count_12m: int, monday_friday_risk: bool}
     */
    public function execute(int $employeeId, ?Carbon $referenceDate = null): array
    {
        $reference = ($referenceDate ?? now())->copy()->startOfDay();

        $absentTypeId = IncidentType::where('code', 'ABSENT')->value('id');
        if (! $absentTypeId) {
            return ['is_abandonment' => false, 'consecutive_absences' => 0, 'monday_friday_count_12m' => 0, 'monday_friday_risk' => false];
        }

        $threshold = (int) (OperationalSetting::where('key', 'rip.abandonment_consecutive_days')->value('value') ?? 3);
        $mfLimit = (int) (OperationalSetting::where('key', 'rip.monday_friday_limit_12m')->value('value') ?? 4);

        $dates = AttendanceIncident::where('employee_id', $employeeId)
            ->where('incident_type_id', $absentTypeId)
            ->where('incident_date', '<=', $reference->toDateString())
            ->orderByDesc('incident_date')
            ->limit(30)
            ->pluck('incident_date')
            ->map(fn ($d) => Carbon::parse($d)->startOfDay())
            ->values();

        $consecutive = 0;
        $cursor = $reference->copy();
        $dateSet = $dates->map(fn (Carbon $d) => $d->toDateString())->flip()->toArray();

        while (isset($dateSet[$cursor->toDateString()])) {
            $consecutive++;
            $cursor->subDay();
        }

        // Lunes/viernes en ventana móvil 12m (incluye turnos rotativos: día anterior/posterior a libre se cuenta igual).
        $since = $reference->copy()->subMonths(12);
        $mfCount = AttendanceIncident::where('employee_id', $employeeId)
            ->where('incident_type_id', $absentTypeId)
            ->whereBetween('incident_date', [$since->toDateString(), $reference->toDateString()])
            ->where(function ($q) {
                $q->whereRaw('EXTRACT(DOW FROM incident_date) IN (1,5)');
            })
            ->count();

        return [
            'is_abandonment' => $consecutive > $threshold,
            'consecutive_absences' => $consecutive,
            'monday_friday_count_12m' => $mfCount,
            'monday_friday_risk' => $mfCount > $mfLimit,
        ];
    }
}
