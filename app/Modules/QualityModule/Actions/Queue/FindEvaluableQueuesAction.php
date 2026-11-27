<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Queue;

use App\Modules\ConnectModule\Models\CallQueue;
use Illuminate\Support\Collection;

final class FindEvaluableQueuesAction
{
    /**
     * @return Collection<int, CallQueue>
     */
    public function execute(): Collection
    {
        return CallQueue::qualityEvaluable()->orderBy('name')->get();
    }
}
