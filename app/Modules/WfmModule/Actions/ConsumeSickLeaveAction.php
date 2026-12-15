<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\WfmModule\Models\SickLeaveLedger;
use Illuminate\Support\Facades\DB;

/**
 * Descuento del fondo de enfermedad al aprobar incapacidad común.
 */
final class ConsumeSickLeaveAction
{
    public function execute(int $employeeId, float $days, ?int $year = null): SickLeaveLedger
    {
        return DB::transaction(function () use ($employeeId, $days, $year) {
            $year ??= (int) now()->year;

            $ledger = SickLeaveLedger::lockForUpdate()->firstOrNew([
                'employee_id' => $employeeId,
                'year' => $year,
            ]);

            if ($ledger->balance_days < $days) {
                throw new AttendanceRuleException('Fondo de enfermedad insuficiente; se exige certificado médico (Art. 16).');
            }

            $ledger->consumed_days = (float) $ledger->consumed_days + $days;
            $ledger->save();

            return $ledger->refresh();
        });
    }
}
