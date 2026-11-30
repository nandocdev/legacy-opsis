<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Connect;

use App\Shared\DTOs\Connect\CallQueueSummaryDTO;

interface CallQueueLookupInterface
{
    public function findById(int $queueId): ?CallQueueSummaryDTO;

    /**
     * @return array<int, CallQueueSummaryDTO>
     */
    public function getQualityEvaluableQueues(bool $onlyActive = true): array;
}
