<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeaveRequestDecision
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public mixed $leaveRequest,
        public string $status,
        public int|string $decidedByUserId,
        public ?string $reason = null,
    ) {}
}
