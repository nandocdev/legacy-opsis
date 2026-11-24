<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Services;

use App\Modules\WfmModule\Models\IntradayActivity;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\WeeklyScheduleAssignment;
use App\Shared\Contracts\WfmModule\ScheduleValidationInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class ScheduleValidationService implements ScheduleValidationInterface
{
    /**
     * Valida que una hora de inicio sea anterior a la hora de fin.
     */
    public function validateTimes(string $startTime, string $endTime): bool
    {
        $start = Carbon::parse($startTime);
        $end = Carbon::parse($endTime);

        return $end->gt($start);
    }

    /**
     * Combina una fecha con una hora que puede venir como string (H:i),
     * objeto Carbon/DateTime (por los casts datetime del modelo) o null.
     */
    private function timeOnDate(string $date, mixed $time): ?Carbon
    {
        if ($time === null || $time === '') {
            return null;
        }

        try {
            $timePart = $time instanceof \DateTimeInterface
                ? Carbon::parse($time)->format('H:i')
                : substr(trim((string) $time), 0, 5);

            return Carbon::parse($date.' '.$timePart);
        } catch (\Throwable $th) {
            return null;
        }
    }

    /**
     * Verifica si existe una colisión con turnos principales asignados para el mismo día y empleado.
     */
    public function hasWeeklyAssignmentOverlap(
        int $employeeId,
        int $weeklyScheduleId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $ignoreAssignmentId = null
    ): bool {
        $query = WeeklyScheduleAssignment::where('weekly_schedule_id', $weeklyScheduleId)
            ->where('employee_id', $employeeId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_replaced', false);

        if ($ignoreAssignmentId) {
            $query->where('id', '!=', $ignoreAssignmentId);
        }

        $existing = $query->first();

        if (! $existing || ! $existing->start_time || ! $existing->end_time) {
            return false;
        }

        // Validar solapamiento matemático de las horas
        $newStart = Carbon::parse($startTime);
        $newEnd = Carbon::parse($endTime);

        $existStart = Carbon::parse($existing->start_time);
        $existEnd = Carbon::parse($existing->end_time);

        return $newStart->lt($existEnd) && $newEnd->gt($existStart);
    }

    /**
     * Verifica si existe una colisión con actividades intradía (breaks, reuniones, almuerzos)
     * registradas para el empleado en la fecha y rango especificados.
     * Utiliza la comparación de rangos nativa de PostgreSQL (TSTZRANGE).
     */
    public function hasIntradayActivityCollision(
        int $employeeId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreActivityId = null
    ): bool {
        $startTz = Carbon::parse($date.' '.$startTime)->toIso8601String();
        $endTz = Carbon::parse($date.' '.$endTime)->toIso8601String();

        $query = IntradayActivity::where('employee_id', $employeeId);

        if ($ignoreActivityId) {
            $query->where('id', '!=', $ignoreActivityId);
        }

        if (DB::getDriverName() === 'pgsql') {
            // Comparación nativa de solapamiento de rangos de tiempo (&&) en PostgreSQL
            return $query->whereRaw('time_range && tstzrange(?, ?)', [$startTz, $endTz])->exists();
        }

        // Fallback básico para testing en base de datos no-PostgreSQL
        return false;
    }

    /**
     * Verifica si existe solapamiento con excepciones programadas (vacaciones, citas, permisos).
     */
    public function hasExceptionOverlap(
        int $employeeId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreExceptionId = null
    ): bool {
        $start = Carbon::parse($date.' '.$startTime);
        $end = Carbon::parse($date.' '.$endTime);

        $query = ScheduleException::where('employee_id', $employeeId)
            ->where(function ($q) use ($start, $end) {
                $q->where('start_at', '<', $end)
                    ->where('end_at', '>', $start);
            });

        if ($ignoreExceptionId) {
            $query->where('id', '!=', $ignoreExceptionId);
        }

        return $query->exists();
    }

    /**
     * Detecta inconsistencias de mallas horarias (turnos vs excepciones, actividades vs excepciones)
     * para una fecha específica. Retorna una lista de alertas textuales descriptivas.
     */
    public function detectScheduleConflicts(string $date): array
    {
        $conflicts = [];
        $carbonDate = Carbon::parse($date);
        $startOfDay = $carbonDate->copy()->startOfDay();
        $endOfDay = $carbonDate->copy()->endOfDay();

        // 1. Obtener excepciones del día
        $exceptions = ScheduleException::where('start_at', '<=', $endOfDay)
            ->where('end_at', '>=', $startOfDay)
            ->with('employee')
            ->get();

        foreach ($exceptions as $ex) {
            $employee = $ex->employee;
            if (! $employee) {
                continue;
            }

            // Un rango sin duración no cubre tiempo de jornada: se reporta
            // como advertencia (no bloquea) en lugar de colisión.
            if ($ex->end_at && $ex->start_at && $ex->end_at->lte($ex->start_at)) {
                $conflicts[] = [
                    'type' => 'invalid_exception_range',
                    'employee_name' => $employee->full_name ?? $employee->name,
                    'message' => "Excepción sin duración válida ({$ex->start_at->format('d/m H:i')} – {$ex->end_at->format('H:i')}): no cubre tiempo de jornada; revísela en Excepciones.",
                ];

                continue;
            }

            // Ver si tiene turno asignado hoy
            $assignment = WeeklyScheduleAssignment::where('employee_id', $employee->id)
                ->where('day_of_week', $carbonDate->dayOfWeekIso)
                ->where('is_replaced', false)
                ->whereHas('weeklySchedule', function ($q) use ($date) {
                    $q->where('week_start_date', '<=', $date)
                        ->where('week_end_date', '>=', $date);
                })
                ->with('schedule')
                ->first();

            if ($assignment && $assignment->schedule && $assignment->start_time && $assignment->end_time) {
                $exStart = $ex->start_at;
                $exEnd = $ex->end_at;

                // Los horarios del modelo vienen casteados a datetime:
                // se normalizan a hora antes de combinarlos con la fecha.
                $shiftStart = $this->timeOnDate($date, $assignment->start_time);
                $shiftEnd = $this->timeOnDate($date, $assignment->end_time);

                // Ventana normalizada (soporta turnos nocturnos que cruzan medianoche).
                $shiftEndNorm = $shiftStart && $shiftEnd && $shiftEnd->lte($shiftStart)
                    ? $shiftEnd->copy()->addDay()
                    : $shiftEnd;

                if ($shiftStart && $shiftEndNorm && $exStart->lt($shiftEndNorm) && $exEnd->gt($shiftStart)) {
                    if ($ex->is_full_day || ($exStart->lte($shiftStart) && $exEnd->gte($shiftEndNorm))) {
                        // Una jornada completa cubre cualquier turno, incluso uno asignado
                        // con posterioridad al permiso (o un turno nocturno que cruza medianoche).
                        // es ausencia planificada, no inconsistencia. No bloquea;
                        // se reporta para verificar reemplazo si se requiere cobertura.
                        $conflicts[] = [
                            'type' => 'shift_exception_covered',
                            'employee_name' => $employee->full_name ?? $employee->name,
                            'message' => "Turno cubierto por excepción ({$exStart->format('H:i')}-{$exEnd->format('H:i')}) para {$employee->name}: el horario queda registrado y cubierto; verifique reemplazo si requiere cobertura.",
                        ];
                    } else {
                        $conflicts[] = [
                            'type' => 'shift_exception_collision',
                            'employee_name' => $employee->full_name ?? $employee->name,
                            'message' => "Conflicto en {$employee->name}: Excepción programada ({$exStart->format('H:i')}-{$exEnd->format('H:i')}) se solapa parcialmente con su turno ({$shiftStart->format('H:i')}-{$shiftEnd->format('H:i')}).",
                        ];
                    }
                }
            }

            // Ver si tiene actividades intradía que colisionen hoy
            $activities = IntradayActivity::where('employee_id', $employee->id)
                ->whereRaw('time_range && tstzrange(?, ?)', [$startOfDay->toIso8601String(), $endOfDay->toIso8601String()])
                ->get();

            foreach ($activities as $act) {
                $actStart = $act->getRangeStart();
                $actEnd = $act->getRangeEnd();

                if ($actStart && $actEnd) {
                    if ($actStart->lt($ex->end_at) && $actEnd->gt($ex->start_at)) {
                        $conflicts[] = [
                            'type' => 'activity_exception_collision',
                            'employee_name' => $employee->full_name ?? $employee->name,
                            'message' => "Conflicto en {$employee->name}: Actividad intradía ({$actStart->format('H:i')}-{$actEnd->format('H:i')}) se solapa con excepción ({$ex->start_at->format('H:i')}-{$ex->end_at->format('H:i')}).",
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }
}
