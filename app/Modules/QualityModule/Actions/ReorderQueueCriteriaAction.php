<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions;

use App\Modules\QualityModule\Models\QueueCriteria;
use Illuminate\Support\Facades\DB;

class ReorderQueueCriteriaAction
{
    public function moveUp(string $queueCriteriaId): void
    {
        DB::transaction(function () use ($queueCriteriaId): void {
            $qc = QueueCriteria::query()->whereKey($queueCriteriaId)->lockForUpdate()->firstOrFail();

            $prev = QueueCriteria::where('queue_id', $qc->queue_id)
                ->where('orden', '<', $qc->orden)
                ->orderByDesc('orden')
                ->lockForUpdate()
                ->first();

            if ($prev) {
                $temp = $qc->orden;
                $qc->update(['orden' => $prev->orden]);
                $prev->update(['orden' => $temp]);
            }
        });
    }

    public function moveDown(string $queueCriteriaId): void
    {
        DB::transaction(function () use ($queueCriteriaId): void {
            $qc = QueueCriteria::query()->whereKey($queueCriteriaId)->lockForUpdate()->firstOrFail();

            $next = QueueCriteria::where('queue_id', $qc->queue_id)
                ->where('orden', '>', $qc->orden)
                ->orderBy('orden')
                ->lockForUpdate()
                ->first();

            if ($next) {
                $temp = $qc->orden;
                $qc->update(['orden' => $next->orden]);
                $next->update(['orden' => $temp]);
            }
        });
    }
}
