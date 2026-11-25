<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CancelImprovementPlanAction
{
    public function execute(ImprovementPlan $plan, ?string $reason = null): ImprovementPlan
    {
        return DB::transaction(function () use ($plan, $reason) {
            $locked = ImprovementPlan::lockForUpdate()->findOrFail($plan->id);

            if (! in_array($locked->status, [ImprovementPlanStatus::Draft, ImprovementPlanStatus::Active], true)) {
                throw new InvalidArgumentException('Solo un plan abierto puede cancelarse.');
            }

            $locked->update([
                'status' => ImprovementPlanStatus::Cancelled,
                'result_notes' => $reason ?? $locked->result_notes,
            ]);

            AuditLog::log($locked, 'cancelled');

            return $locked->refresh();
        });
    }
}
