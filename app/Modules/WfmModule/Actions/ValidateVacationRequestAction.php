<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\VacationLedger;
use Carbon\CarbonInterface;

/**
 * Validador de vacaciones RIP Arts. 42-44.
 * Reutiliza almacenamiento existente LeaveRequest(vacation) + ScheduleException V.
 *
 * - Inicio en día hábil (Art. 44), resolución día 1 o 16 (Art. 43.4).
 * - Fraccionamiento mínimo 7 días (Art. 43.6).
 * - Tope acumulación 60 días (Art. 43.3).
 * - Preaviso ≥30 días (Art. 44), salvo excepción DG.
 */
final class ValidateVacationRequestAction
{
    /**
     * @param  array{dg_exception?: bool}  $context
     */
    public function execute(CreateLeaveRequestDTO $dto, array $context = []): void
    {
        $minFraction = (int) (OperationalSetting::where('key', 'rip.vacation_min_fraction')->value('value') ?? 7);
        $maxAccum = (float) (OperationalSetting::where('key', 'rip.vacation_max_accumulation')->value('value') ?? 60);

        // Inicio en día hábil.
        if ($dto->startTime->isWeekend()) {
            throw new AttendanceRuleException('Vacaciones deben iniciar en día hábil (Art. 44).');
        }

        // Resolución día 1 o 16 para planilla.
        if (! in_array((int) $dto->startTime->day, [1, 16], true)) {
            throw new AttendanceRuleException('Vacaciones se resuelven día 1 o 16 (Art. 43.4).');
        }

        $days = $this->calendarDays($dto->startTime, $dto->endTime);

        if ($days < $minFraction) {
            throw new AttendanceRuleException("Fraccionamiento mínimo {$minFraction} días (Art. 43.6).");
        }

        $ledger = VacationLedger::where('employee_id', $dto->employeeId)->first();
        $balance = $ledger ? $ledger->balance_days : 0;

        if ($balance < $days) {
            throw new AttendanceRuleException('Saldo de vacaciones insuficiente (Art. 42).');
        }

        if ($balance >= $maxAccum) {
            throw new AttendanceRuleException("Acumulación máxima {$maxAccum} días; programar goce inmediato (Art. 43.3).");
        }

        if (($context['dg_exception'] ?? false) !== true) {
            $notice = (int) (OperationalSetting::where('key', 'rip.vacation_notice_days')->value('value') ?? 30);
            if (now()->diffInDays($dto->startTime, false) < $notice) {
                throw new AttendanceRuleException("Vacaciones exigen aviso ≥{$notice} días (Art. 44).");
            }
        }
    }

    private function calendarDays(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) ($start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
    }
}
