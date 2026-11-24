<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\DTOs;

use Carbon\CarbonInterface;

final readonly class LeavePeriodDTO
{
    public function __construct(
        public CarbonInterface $start,
        public CarbonInterface $end,
        public int $minutes,
        public bool $isFullDay
    ) {}

    public function hoursLabel(): string
    {
        return rtrim(rtrim(number_format($this->minutes / 60, 1, ',', ''), '0'), ',');
    }
}
