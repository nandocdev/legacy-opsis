<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use App\Modules\ConnectModule\Models\CallRecord;
use Illuminate\Support\Collection;

final readonly class RandomSelectionResult
{
    /**
     * @param  Collection<int, CallRecord>  $selected
     */
    public function __construct(
        public SamplingResolution $resolution,
        public Collection $selected,
        public int $requestedCount,
        public int $pendingToStart,
        public int $availableCount,
    ) {}
}
