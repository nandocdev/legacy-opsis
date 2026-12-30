<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use Carbon\Carbon;
use Carbon\CarbonInterface;

final class ValidateShiftSwapRestrictionsAction
{
    public const KEY_MAX_PER_TEAM_MONTHLY = 'swap.max_per_team_monthly';

    public const KEY_ABSENCE_COOLDOWN_DAYS = 'swap.absence_cooldown_days';

    public function getMaxPerTeamMonthly(): int
    {
        return max(0, (int) (OperationalSetting::where('key', self::KEY_MAX_PER_TEAM_MONTHLY)->value('value') ?? 0));
    }

    public function getAbsenceCooldownDays(): int
    {
        return max(0, (int) (OperationalSetting::where('key', self::KEY_ABSENCE_COOLDOWN_DAYS)->value('value') ?? 30));
    }

    /**
     * Devuelve la fecha de fin de inhabilitación si el usuario tiene una ausencia
     * injustificada registrada en las fechas de un cambio de turno aprobado dentro
     * de la ventana configurada; null en caso contrario.
     */
    public function getActiveCooldownEnd(int $userId, ?CarbonInterface $referenceDate = null): ?Carbon
    {
        $cooldownDays = $this->getAbsenceCooldownDays();
        if ($cooldownDays <= 0) {
            return null;
        }

        $employeeId = Employee::where('user_id', $userId)->value('id');
        if (! $employeeId) {
            return null;
        }

        $today = ($referenceDate ? Carbon::parse($referenceDate) : Carbon::now())->startOfDay();
        $cutoff = $today->copy()->subDays($cooldownDays)->toDateString();

        $approvedSwaps = ShiftSwapRequest::query()
            ->where('status', 'approved')
            ->where(function ($q) use ($userId) {
                $q->where('requester_id', $userId)
                    ->orWhere('recipient_id', $userId);
            })
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereRaw('COALESCE(end_date, start_date) >= ?', [$cutoff])
            ->get(['id', 'start_date', 'end_date']);

        if ($approvedSwaps->isEmpty()) {
            return null;
        }

        $latestAbsence = ScheduleException::query()
            ->where('employee_id', $employeeId)
            ->whereHas('reason', fn ($q) => $q->where('is_excused', false))
            ->where(function ($q) use ($approvedSwaps) {
                foreach ($approvedSwaps as $swap) {
                    $swapStart = $swap->start_date->toDateString();
                    $swapEnd = ($swap->end_date ?? $swap->start_date)->toDateString();
                    $q->orWhere(function ($qq) use ($swapStart, $swapEnd) {
                        $qq->whereDate('start_at', '<=', $swapEnd)
                            ->whereDate('end_at', '>=', $swapStart);
                    });
                }
            })
            ->orderByDesc('start_at')
            ->first();

        if (! $latestAbsence) {
            return null;
        }

        $cooldownEnd = Carbon::parse($latestAbsence->start_at)->startOfDay()->addDays($cooldownDays);

        return $cooldownEnd->gt($today) ? $cooldownEnd : null;
    }

    /**
     * Cuenta los cambios de turno activos (pendientes, aceptados o aprobados)
     * de un equipo en el mes de la fecha de referencia.
     */
    public function countTeamSwapsInMonth(int $teamId, CarbonInterface $referenceDate, ?int $excludeRequestId = null): int
    {
        $monthStart = Carbon::parse($referenceDate)->startOfMonth()->toDateString();
        $monthEnd = Carbon::parse($referenceDate)->endOfMonth()->toDateString();

        return ShiftSwapRequest::query()
            ->whereIn('status', ['pending', 'accepted', 'approved'])
            ->when($excludeRequestId, fn ($q) => $q->where('id', '!=', $excludeRequestId))
            ->whereDate('start_date', '>=', $monthStart)
            ->whereDate('start_date', '<=', $monthEnd)
            ->where(function ($q) use ($teamId) {
                $q->whereHas('requester.employee', fn ($sq) => $sq->where('team_id', $teamId))
                    ->orWhereHas('recipient.employee', fn ($sq) => $sq->where('team_id', $teamId));
            })
            ->count();
    }

    /**
     * Valida todas las restricciones configuradas para un cambio de turno.
     *
     * @throws \RuntimeException
     */
    public function execute(
        int $requesterUserId,
        int $recipientUserId,
        CarbonInterface|string $startDate,
        ?int $excludeRequestId = null,
    ): void {
        $date = Carbon::parse($startDate)->startOfDay();

        $requesterCooldown = $this->getActiveCooldownEnd($requesterUserId);
        if ($requesterCooldown !== null) {
            throw new \RuntimeException(
                "No puedes solicitar cambios de turno hasta el {$requesterCooldown->format('d/m/Y')} debido a una ausencia injustificada tras un cambio de turno previo."
            );
        }

        $recipientCooldown = $this->getActiveCooldownEnd($recipientUserId);
        if ($recipientCooldown !== null) {
            throw new \RuntimeException(
                "El compañero seleccionado está inhabilitado para cambios de turno hasta el {$recipientCooldown->format('d/m/Y')} debido a una ausencia injustificada tras un cambio de turno previo."
            );
        }

        $maxPerTeam = $this->getMaxPerTeamMonthly();
        if ($maxPerTeam <= 0) {
            return;
        }

        $teamIds = Employee::query()
            ->whereIn('user_id', [$requesterUserId, $recipientUserId])
            ->whereNotNull('team_id')
            ->pluck('team_id')
            ->unique()
            ->values();

        foreach ($teamIds as $teamId) {
            $count = $this->countTeamSwapsInMonth((int) $teamId, $date, $excludeRequestId);
            if ($count >= $maxPerTeam) {
                $teamName = Team::whereKey($teamId)->value('name') ?? "#{$teamId}";
                $monthLabel = $date->translatedFormat('F Y');

                throw new \RuntimeException(
                    "El equipo {$teamName} ya alcanzó el límite mensual de {$maxPerTeam} cambio(s) de turno para {$monthLabel}."
                );
            }
        }
    }
}
