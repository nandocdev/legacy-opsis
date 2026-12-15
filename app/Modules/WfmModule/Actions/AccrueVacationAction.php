<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\VacationLedger;
use Illuminate\Support\Facades\DB;

/**
 * Devengo de vacaciones RIP Art. 42: 1 día por cada 11 trabajados.
 */
final class AccrueVacationAction
{
    public function execute(int $employeeId, int $workedDays): VacationLedger
    {
        return DB::transaction(function () use ($employeeId, $workedDays) {
            $ledger = VacationLedger::lockForUpdate()->firstOrNew(['employee_id' => $employeeId]);

            $ledger->accrued_days = (float) ($ledger->accrued_days ?? 0) + floor($workedDays / 11);
            $ledger->save();

            return $ledger->refresh();
        });
    }

    public static function maxAccumulation(): float
    {
        return (float) (OperationalSetting::where('key', 'rip.vacation_max_accumulation')->value('value') ?? 60);
    }
}
