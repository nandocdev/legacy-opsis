<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\DisciplinaryCase;
use App\Modules\PersonnelModule\Models\SanctionCatalog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Apertura y sanción RIP Arts. 119-130, 157.
 * Prescripción 12m desde conocimiento (Art. 130), reincidencia 3a (Art. 129).
 * Verbal no va al expediente (Art. 120).
 */
final class ApplySanctionAction
{
    /**
     * @return array{case: DisciplinaryCase, reincidence: bool}
     */
    public function execute(int $employeeId, string $sanctionCode, string $knownAt, ?string $dischargeText = null): array
    {
        return DB::transaction(function () use ($employeeId, $sanctionCode, $knownAt, $dischargeText) {
            $catalog = SanctionCatalog::where('code', $sanctionCode)->lockForUpdate()->firstOrFail();
            $known = Carbon::parse($knownAt)->startOfDay();

            // Prescripción: >12 meses desde conocimiento.
            if ($known->lessThan(now()->copy()->subMonths(12)->startOfDay())) {
                throw new AttendanceRuleException('Acción prescrita: >12 meses desde conocimiento (Art. 130).');
            }

            // Reincidencia: misma falta firme en 3 años.
            $reincidence = DisciplinaryCase::where('employee_id', $employeeId)
                ->where('sanction_id', $catalog->id)
                ->where('status', 'firm')
                ->where('firm_at', '>=', now()->subYears(3)->toDateString())
                ->exists();

            $sanction = $reincidence && $catalog->repeat_sanction
                ? $catalog->repeat_sanction
                : $catalog->first_sanction;

            $isVerbal = str_contains(strtolower($sanction), 'verbal');

            $case = DisciplinaryCase::create([
                'employee_id' => $employeeId,
                'sanction_id' => $catalog->id,
                'known_at' => $known->toDateString(),
                'sanction_applied' => $sanction,
                'discharge_text' => $dischargeText,
                'discharge_at' => $dischargeText ? now() : null,
                'status' => 'firm',
                'firm_at' => now()->toDateString(),
                'in_record' => ! $isVerbal,
            ]);

            return ['case' => $case->refresh(), 'reincidence' => $reincidence];
        });
    }
}
