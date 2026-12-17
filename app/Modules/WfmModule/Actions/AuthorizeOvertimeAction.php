<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\WfmModule\Models\CompensatoryBalance;
use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\OvertimeRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Autorización de tiempo extraordinario RIP Arts. 96-99.
 * Reutiliza LeaveRequest compensatorio como consumo; no duplica ApprovedIntradayPeriod.
 *
 * - Pre-autorización obligatoria previa (Art. 96/98).
 * - Tope diario < jornada regular; mensual ≤25% (DG hasta 50%).
 * - Tarifa Art. 99; reclamo >1 año improcedente (Art. 98).
 */
final class AuthorizeOvertimeAction
{
    /**
     * @param  array{dg_approved?: bool}  $context
     */
    public function execute(
        int $employeeId,
        CarbonInterface $workDate,
        int $minutes,
        float $monthlySalary,
        string $mode = 'pago',
        array $context = [],
    ): OvertimeRequest {
        return DB::transaction(function () use ($employeeId, $workDate, $minutes, $monthlySalary, $mode, $context) {
            $jornada = (int) (OperationalSetting::where('key', 'rip.regular_jornada_minutes')->value('value') ?? 480);
            if ($minutes >= $jornada) {
                throw new AttendanceRuleException('Extra no puede ser ≥ jornada regular (Art. 96).');
            }

            if ($workDate->diffInYears(now()) >= 1 && $workDate->lessThan(now()->subYear())) {
                throw new AttendanceRuleException('Reclamo >1 año improcedente (Art. 98).');
            }

            $monthStart = $workDate->copy()->startOfMonth()->toDateString();
            $monthEnd = $workDate->copy()->endOfMonth()->toDateString();

            $monthMinutes = (int) OvertimeRequest::where('employee_id', $employeeId)
                ->whereBetween('work_date', [$monthStart, $monthEnd])
                ->whereIn('status', ['approved', 'paid', 'compensated'])
                ->sum('minutes');

            $rate = $monthlySalary <= 1000
                ? (float) (OperationalSetting::where('key', 'rip.overtime_rate_low')->value('value') ?? 5.50)
                : (float) (OperationalSetting::where('key', 'rip.overtime_rate_high')->value('value') ?? 6.00);

            $projectedAmount = (($monthMinutes + $minutes) / 60) * $rate;
            $pct = $monthlySalary > 0 ? ($projectedAmount / $monthlySalary) * 100 : 100;

            $maxPct = (float) (OperationalSetting::where('key', 'rip.overtime_max_pct')->value('value') ?? 25);
            $dgMax = (float) (OperationalSetting::where('key', 'rip.overtime_dg_max_pct')->value('value') ?? 50);

            $needsDg = $pct > $maxPct;

            if ($pct > $dgMax) {
                throw new AttendanceRuleException("Supera tope DG {$dgMax}% (Art. 97).");
            }

            if ($needsDg && ($context['dg_approved'] ?? false) !== true) {
                throw new AttendanceRuleException("Requiere escalado DG >{$maxPct}% (Art. 97.4).");
            }

            $request = OvertimeRequest::create([
                'employee_id' => $employeeId,
                'work_date' => $workDate->toDateString(),
                'minutes' => $minutes,
                'monthly_salary' => $monthlySalary,
                'mode' => $mode,
                'status' => 'approved',
                'authorized_at' => now(),
            ]);

            if ($mode === 'compensatorio') {
                $this->creditCompensatory($employeeId, $minutes, $workDate);
                $request->update(['status' => 'compensated']);
            }

            return $request->refresh();
        });
    }

    private function creditCompensatory(int $employeeId, int $minutes, CarbonInterface $workDate): void
    {
        // Año fiscal calendario; Q4 expira fin Q1 siguiente (Art. 100).
        $isQ4 = (int) $workDate->month >= 10;
        $expires = $isQ4
            ? $workDate->copy()->addYear()->startOfYear()->addMonths(2)->endOfMonth()->toDateString()
            : $workDate->copy()->endOfYear()->toDateString();

        CompensatoryBalance::create([
            'employee_id' => $employeeId,
            'minutes_earned' => $minutes,
            'minutes_consumed' => 0,
            'earned_at' => $workDate->toDateString(),
            'expires_at' => $expires,
        ]);
    }

    public static function viatic(float $transport): array
    {
        $food = (float) (OperationalSetting::where('key', 'rip.viatic_food')->value('value') ?? 4.00);
        $maxT = (float) (OperationalSetting::where('key', 'rip.viatic_transport_max')->value('value') ?? 10.00);

        return ['food' => $food, 'transport' => min($transport, $maxT)];
    }
}
