<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\PerformanceEvaluation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Evaluación del desempeño RIP Arts. 72-74, 136.25.
 * Ordinaria anual (≥3 meses), especial (prueba), extraordinaria (6m).
 */
final class RegisterPerformanceEvaluationAction
{
    /**
     * @return array{evaluation: PerformanceEvaluation, dismissal_risk: bool}
     */
    public function execute(
        int $employeeId,
        string $type,
        string $periodStart,
        string $periodEnd,
        string $result,
        int $evaluatorId,
    ): array {
        return DB::transaction(function () use ($employeeId, $type, $periodStart, $periodEnd, $result, $evaluatorId) {
            $start = Carbon::parse($periodStart);
            $end = Carbon::parse($periodEnd);

            if ($type === 'ordinaria' && $start->diffInMonths($end) < 3) {
                throw new AttendanceRuleException('Ordinaria exige ≥3 meses (Art. 74).');
            }

            $evaluation = PerformanceEvaluation::create([
                'employee_id' => $employeeId,
                'type' => $type,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'result' => $result,
                'evaluator_id' => $evaluatorId,
            ]);

            // 2 insatisfactorias consecutivas = destitución (Art. 136.25).
            $lastTwo = PerformanceEvaluation::where('employee_id', $employeeId)
                ->orderByDesc('period_end')
                ->limit(2)
                ->pluck('result')
                ->all();

            $dismissalRisk = count($lastTwo) === 2
                && $lastTwo[0] === 'no_satisfactorio'
                && $lastTwo[1] === 'no_satisfactorio';

            return ['evaluation' => $evaluation, 'dismissal_risk' => $dismissalRisk];
        });
    }
}
