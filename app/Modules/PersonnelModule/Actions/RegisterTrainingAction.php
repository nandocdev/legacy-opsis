<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\Models\TrainingRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Registro de capacitación RIP Arts. 84-87.
 * Constancia ≤1 mes (30 días), meta 40h/año certificada por jefe.
 *
 * @return array{record: TrainingRecord, permanence_until: ?string}
 */
final class RegisterTrainingAction
{
    public function execute(
        int $employeeId,
        float $hours,
        string $activityType,
        bool $sponsored,
        string $completedAt,
    ): array {
        return DB::transaction(function () use ($employeeId, $hours, $activityType, $sponsored, $completedAt) {
            $completed = Carbon::parse($completedAt);

            $record = TrainingRecord::create([
                'employee_id' => $employeeId,
                'year' => (int) $completed->year,
                'hours' => $hours,
                'activity_type' => $activityType,
                'sponsored' => $sponsored,
                'completed_at' => $completed->toDateString(),
                'certificate_due_at' => $completed->copy()->addDays(30)->toDateString(),
            ]);

            // Permanencia 2x duración patrocinada (Art. 85): horas/8 = días, x2.
            $permanenceUntil = null;
            if ($sponsored) {
                $days = max(1, (int) ceil($hours / 8) * 2);
                $permanenceUntil = $completed->copy()->addDays($days)->toDateString();
            }

            return ['record' => $record->refresh(), 'permanence_until' => $permanenceUntil];
        });
    }

    public static function yearlyHours(int $employeeId, int $year): float
    {
        return (float) TrainingRecord::where('employee_id', $employeeId)->where('year', $year)->sum('hours');
    }
}
