<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\SickLeaveLedger;
use Illuminate\Support\Facades\DB;

/**
 * Fondo de enfermedad no profesional RIP Art. 55.
 * +1 día por cada 24 días calendario trabajados, tope 15/año.
 */
final class AccrueSickLeaveAction
{
    public function execute(int $employeeId, int $workedCalendarDays, ?int $year = null): SickLeaveLedger
    {
        $year ??= (int) now()->year;

        return DB::transaction(function () use ($employeeId, $workedCalendarDays, $year) {
            $max = (float) (OperationalSetting::where('key', 'rip.sick_max_yearly')->value('value') ?? 15);

            $ledger = SickLeaveLedger::lockForUpdate()->firstOrNew([
                'employee_id' => $employeeId,
                'year' => $year,
            ]);

            $earned = floor($workedCalendarDays / 24);
            $ledger->accrued_days = min($max, (float) ($ledger->accrued_days ?? 0) + $earned);
            $ledger->save();

            return $ledger->refresh();
        });
    }
}
