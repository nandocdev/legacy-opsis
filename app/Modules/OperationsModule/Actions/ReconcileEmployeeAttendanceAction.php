<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Actions;

use App\Modules\CoreModule\Models\User;
use App\Modules\OperationsModule\Models\AttendanceIncident;
use App\Modules\OperationsModule\Models\IncidentType;
use App\Modules\WfmModule\Notifications\AttendanceIncidentNotification;
use App\Shared\Contracts\Employees\EmployeeInterface;
use App\Shared\DTOs\NotificationDTO;
use App\Shared\Enums\NotificationType;
use App\Modules\OperationsModule\Events\AttendanceIncidentRegistered;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Acción para reconciliar la asistencia de un empleado y generar incidentes operativos.
 *
 * [RIESGOS]
 * - Duplicidad de incidentes: mitigada por UNIQUE(employee_id, incident_type_id, incident_date)
 *   y firstOrCreate; los efectos se ejecutan solo si la incidencia fue creada.
 * - Falsos positivos: Depende de la calidad de datos en ConnectModule (Cisco).
 */
final class ReconcileEmployeeAttendanceAction
{
    public function __construct(
        private readonly GetEmployeePerformanceAction $performanceAction
    ) {}

    /**
     * Ejecuta la reconciliación para un empleado en una fecha específica.
     *
     * @return array<int, string>
     */
    public function execute(EmployeeInterface $employee, CarbonInterface $date): array
    {
        $carbonDate = Carbon::instance($date);
        $performance = $this->performanceAction->execute($employee, $carbonDate);
        $attendance = $performance->attendance;

        [$results, $createdIncidents] = DB::transaction(function () use ($employee, $date, $attendance): array {
            $results = [];
            $createdIncidents = [];

            if ($attendance['status'] === 'tardanza') {
                $incident = $this->recordIncident(
                    $employee,
                    'LATE',
                    $date,
                    $attendance['scheduled_entry'],
                    $attendance['actual_entry'],
                    "Tardanza detectada automáticamente: {$attendance['diff_minutes']} minutos."
                );

                if ($incident) {
                    $results[] = 'LATE';
                    $createdIncidents[] = $incident;
                }
            }

            if ($attendance['status'] === 'ausente' && $this->shouldMarkAsAbsent($attendance, $date)) {
                $incident = $this->recordIncident(
                    $employee,
                    'ABSENT',
                    $date,
                    $attendance['scheduled_entry'],
                    null,
                    'Ausencia detectada: No se registraron marcas en Cisco para la jornada programada.'
                );

                if ($incident) {
                    $results[] = 'ABSENT';
                    $createdIncidents[] = $incident;
                }
            }

            return [$results, $createdIncidents];
        });

        foreach ($createdIncidents as $incident) {
            $this->dispatchIncidentEffects($incident);
        }

        return $results;
    }

    /**
     * Determina si ya es momento de marcar una ausencia.
     */
    private function shouldMarkAsAbsent(array $attendance, CarbonInterface $date): bool
    {
        if (! $date->isToday()) {
            return true;
        }

        if (empty($attendance['scheduled_entry'])) {
            return false;
        }

        $scheduledStart = Carbon::parse($attendance['scheduled_entry'])->setDate($date->year, $date->month, $date->day);

        return $scheduledStart->diffInMinutes(now(), false) > 120;
    }

    /**
     * Registra un incidente si no existe uno previo para el mismo tipo y día.
     */
    private function recordIncident(
        EmployeeInterface $employee,
        string $typeCode,
        CarbonInterface $date,
        ?string $startTime,
        ?string $endTime,
        string $comment
    ): ?AttendanceIncident {
        $type = IncidentType::where('code', $typeCode)->first();
        if (! $type) {
            Log::warning("ReconcileAttendance: No se encontró el tipo de incidente {$typeCode}");

            return null;
        }

        $incident = AttendanceIncident::firstOrCreate(
            [
                'employee_id' => $employee->getId(),
                'incident_type_id' => $type->id,
                'incident_date' => $date->toDateString(),
            ],
            [
                'start_time' => $startTime,
                'end_time' => $endTime,
                'admin_comment' => $comment,
            ],
        );

        if (! $incident->wasRecentlyCreated) {
            return null;
        }

        return $incident;
    }

    /**
     * Efectos externos ejecutados únicamente después del commit de la incidencia.
     */
    private function dispatchIncidentEffects(AttendanceIncident $incident): void
    {
        $incident->loadMissing(['employee', 'type']);
        $type = $incident->type;

        if ($type === null) {
            return;
        }

        $user = $incident->employee?->user_id
            ? User::find($incident->employee->user_id)
            : null;

        if ($user) {
            $incidentDate = $incident->incident_date ?? now();

            $dto = new NotificationDTO(
                title: 'Incidencia registrada',
                message: "Se ha registrado una incidencia de tipo '{$type->name}' para el día {$incidentDate->format('d/m/Y')}.",
                summary: 'Se detectó una incidencia de asistencia.',
                actionUrl: route('schedules.my-schedule'),
                icon: 'exclamation-triangle',
                level: 'warning',
                notificationType: NotificationType::AttendanceIncident->value,
                facts: [
                    ['label' => 'Tipo', 'value' => $type->name],
                    ['label' => 'Fecha', 'value' => $incidentDate->format('d/m/Y')],
                ],
                recommendation: 'Si consideras que existe un error, comunícate con tu supervisor.',
                resourceType: 'attendance_incident',
                resourceId: (string) $incident->id,
            );

            $user->notify(new AttendanceIncidentNotification($dto));
        }

        AttendanceIncidentRegistered::dispatch($incident, $type->code);
    }
}
