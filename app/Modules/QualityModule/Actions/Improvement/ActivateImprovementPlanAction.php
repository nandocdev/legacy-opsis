<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ActivateImprovementPlanAction
{
    public function execute(ImprovementPlan $plan): ImprovementPlan
    {
        return DB::transaction(function () use ($plan) {
            $locked = ImprovementPlan::lockForUpdate()->findOrFail($plan->id);

            if ($locked->status !== ImprovementPlanStatus::Draft) {
                throw new InvalidArgumentException('Solo un plan en borrador puede activarse.');
            }

            $locked->update([
                'status' => ImprovementPlanStatus::Active,
                'start_date' => $locked->start_date ?? now()->toDateString(),
            ]);

            AuditLog::log($locked, 'activated');

            return $locked->refresh();
        });
    }
}
