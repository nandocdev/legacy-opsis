<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Improvement;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordImprovementPlanFollowUpAction
{
    /**
     * @param  array{followed_up_at?: string|null, progress: string, observations?: string|null, evidence?: string|null, next_action?: string|null}  $data
     */
    public function execute(ImprovementPlan $plan, int $userId, array $data): ImprovementPlan
    {
        return DB::transaction(function () use ($plan, $userId, $data) {
            $locked = ImprovementPlan::lockForUpdate()->findOrFail($plan->id);

            if (! $locked->status->isOpen()) {
                throw new InvalidArgumentException('El plan no admite seguimiento en su estado actual.');
            }

            $locked->followUps()->create([
                'user_id' => $userId,
                'followed_up_at' => $data['followed_up_at'] ?? now(),
                'progress' => $data['progress'],
                'observations' => $data['observations'] ?? null,
                'evidence' => $data['evidence'] ?? null,
                'next_action' => $data['next_action'] ?? null,
            ]);

            AuditLog::log($locked, 'follow_up_recorded');

            return $locked->refresh();
        });
    }
}
