<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Services;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Shared\Contracts\Connect\CallQueueLookupInterface;
use App\Shared\DTOs\Connect\CallQueueSummaryDTO;

final class CallQueueLookupService implements CallQueueLookupInterface
{
    public function findById(int $queueId): ?CallQueueSummaryDTO
    {
        $queue = CallQueue::query()->find($queueId);

        return $queue instanceof CallQueue ? $this->toDTO($queue) : null;
    }

    public function getQualityEvaluableQueues(bool $onlyActive = true): array
    {
        return CallQueue::query()
            ->where('is_quality_evaluable', true)
            ->when($onlyActive, static fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get()
            ->map(fn (CallQueue $queue): CallQueueSummaryDTO => $this->toDTO($queue))
            ->all();
    }

    private function toDTO(CallQueue $queue): CallQueueSummaryDTO
    {
        return new CallQueueSummaryDTO(
            id: (int) $queue->id,
            name: (string) $queue->name,
            csqId: $queue->csq_id !== null ? (string) $queue->csq_id : null,
            isActive: (bool) $queue->is_active,
            isQualityEvaluable: (bool) $queue->is_quality_evaluable,
            channelId: $queue->channel_id !== null ? (int) $queue->channel_id : null,
        );
    }
}
