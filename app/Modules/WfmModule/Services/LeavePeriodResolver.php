<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Services;

use App\Modules\WfmModule\DTOs\LeavePeriodDTO;
use Carbon\Carbon;

final class LeavePeriodResolver
{
    /** Jornada estándar de 8 horas (art. 30 de la Ley 462). */
    public const STANDARD_WORKDAY_MINUTES = 480;

    /**
     * Resuelve el rango y la duración de un permiso.
     *
     * Una jornada completa se registra como ventana de todo el día: no depende
     * de que exista un turno asignado y cubre cualquier horario que se asigne
     * después, evitando colisiones al planificar la semana.
     */
    public function resolve(string $date, bool $isFullDay, ?string $startTime, ?string $endTime): LeavePeriodDTO
    {
        if ($isFullDay) {
            $day = Carbon::parse($date);

            return new LeavePeriodDTO(
                start: $day->copy()->startOfDay(),
                end: $day->copy()->endOfDay(),
                minutes: self::STANDARD_WORKDAY_MINUTES,
                isFullDay: true
            );
        }

        $start = Carbon::parse($date.' '.$startTime);
        $end = Carbon::parse($date.' '.$endTime);

        return new LeavePeriodDTO(
            start: $start,
            end: $end,
            minutes: $end->gt($start) ? (int) $start->diffInMinutes($end) : 0,
            isFullDay: false
        );
    }
}
