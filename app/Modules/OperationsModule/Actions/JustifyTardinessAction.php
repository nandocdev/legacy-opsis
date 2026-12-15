<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Actions;

use App\Modules\OperationsModule\DTOs\JustifyTardinessDTO;
use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\IncidentType;
use App\Modules\WfmModule\Models\OperationalSetting;
use Illuminate\Support\Facades\DB;

/**
 * Justificación de tardanzas RIP Arts. 11-12.
 *
 * - 1ª-3ª tardanza del mes: justificable por jefe, genera compensación (Art. 11).
 * - 4ª+ tardanza del mes: jefe no puede justificar, pasa a reporte mensual (Art. 12).
 */
final class JustifyTardinessAction
{
    public function execute(JustifyTardinessDTO $dto): AttendanceIncident
    {
        return DB::transaction(function () use ($dto) {
            $incident = AttendanceIncident::lockForUpdate()->findOrFail($dto->incidentId);

            $type = IncidentType::find($incident->incident_type_id);
            if (! $type || $type->code !== 'LATE') {
                throw new AttendanceRuleException('Solo aplica a tardanzas (LATE).');
            }

            $maxJustifiable = (int) (OperationalSetting::where('key', 'rip.max_justifiable_tardies_per_month')->value('value') ?? 3);

            $monthCount = AttendanceIncident::where('employee_id', $incident->employee_id)
                ->where('incident_type_id', $incident->incident_type_id)
                ->whereYear('incident_date', $incident->incident_date->year)
                ->whereMonth('incident_date', $incident->incident_date->month)
                ->count();

            if ($monthCount > $maxJustifiable) {
                $incident->update([
                    'status' => 'unjustified_mandatory',
                    'admin_comment' => '4ª+ tardanza del mes (Art. 12): no justificable, incluir en reporte mensual.',
                ]);

                throw new AttendanceRuleException('Cuarta tardanza del mes: no justificable por jefatura (Art. 12). Marcada para reporte.');
            }

            $incident->update([
                'status' => 'justified',
                'admin_comment' => $dto->comment !== '' ? $dto->comment : $incident->admin_comment,
                'justified_by' => $dto->justifiedBy,
                'justified_at' => now(),
                'requires_compensation' => true,
            ]);

            return $incident->refresh();
        });
    }
}
