<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CompleteImprovementPlanAction
{
    public function execute(ImprovementPlan $plan, string $resultNotes): ImprovementPlan
    {
        return DB::transaction(function () use ($plan, $resultNotes) {
            $locked = ImprovementPlan::lockForUpdate()->findOrFail($plan->id);

            if ($locked->status !== ImprovementPlanStatus::Active) {
                throw new InvalidArgumentException('Solo un plan activo puede completarse.');
            }

            if (blank($resultNotes)) {
                throw new InvalidArgumentException('Debe registrar el resultado final del plan.');
            }

            $locked->update([
                'status' => ImprovementPlanStatus::Completed,
                'completed_at' => now(),
                'result_notes' => $resultNotes,
            ]);

            AuditLog::log($locked, 'completed');

            return $locked->refresh();
        });
    }
}
