<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShiftSwapRevoked
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public mixed $shiftSwap,
        public int|string $revokerId,
        public string $reason = '',
    ) {}
}
