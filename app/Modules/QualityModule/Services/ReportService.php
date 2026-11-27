<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Services;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Shared\Support\Cache\CachePolicyService;
use Illuminate\Support\Facades\Cache;

class ReportService
{
    public function __construct(
        private readonly CachePolicyService $cachePolicy,
    ) {}

    public function getQueueAverages(): array
    {
        return $this->cachePolicy->remember('quality', 'quality', 'dashboard:averages', function () {
            $queues = CallQueue::qualityEvaluable()->where('is_active', true)->get();
            $averages = [];

            foreach ($queues as $queue) {
                $avg = Evaluation::where('queue_id', $queue->id)
                    ->operational()
                    ->where('status', EvaluationStatus::Completed->value)
                    ->selectRaw('avg(coalesce(score_final, score)) as avg_score')
                    ->value('avg_score');

                $averages[$queue->id] = [
                    'name' => $queue->name,
                    'code' => $queue->name,
                    'average' => round((float) $avg, 2),
                ];
            }

            return $averages;
        });
    }

    public function recalculateQueueAverages(): void
    {
        $this->cachePolicy->flushByPattern('quality', 'quality');

        $queues = CallQueue::qualityEvaluable()->where('is_active', true)->get();
        foreach ($queues as $queue) {
            Cache::forget("quality:queue_avg:{$queue->id}");
        }

        // Trigger cache population
        $this->getQueueAverages();
    }
}
