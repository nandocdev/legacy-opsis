<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateImprovementPlanAction
{
    /**
     * @param  array{title?: string, problem?: string, objective?: string, indicator?: string, initial_value?: string|null, target_value?: string|null, start_date?: string|null, due_date?: string|null, owner_id?: int}  $data
     */
    public function execute(ImprovementPlan $plan, array $data): ImprovementPlan
    {
        return DB::transaction(function () use ($plan, $data) {
            $locked = ImprovementPlan::lockForUpdate()->findOrFail($plan->id);

            if (! in_array($locked->status, [ImprovementPlanStatus::Draft, ImprovementPlanStatus::Active], true)) {
                throw new InvalidArgumentException('Solo un plan en borrador o activo puede editarse.');
            }

            $startDate = $data['start_date'] ?? $locked->start_date?->toDateString();
            $dueDate = $data['due_date'] ?? $locked->due_date?->toDateString();

            if ($startDate !== null && $dueDate !== null && $dueDate < $startDate) {
                throw new InvalidArgumentException('La fecha compromiso del plan debe ser posterior o igual a la fecha de inicio.');
            }

            $locked->update([
                'title' => $data['title'] ?? $locked->title,
                'problem' => $data['problem'] ?? $locked->problem,
                'objective' => $data['objective'] ?? $locked->objective,
                'indicator' => $data['indicator'] ?? $locked->indicator,
                'initial_value' => $data['initial_value'] ?? $locked->initial_value,
                'target_value' => $data['target_value'] ?? $locked->target_value,
                'start_date' => $data['start_date'] ?? $locked->start_date,
                'due_date' => $data['due_date'] ?? $locked->due_date,
                'owner_id' => $data['owner_id'] ?? $locked->owner_id,
            ]);

            AuditLog::log($locked, 'updated');

            return $locked->refresh();
        });
    }
}
