<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Events;

use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ImprovementPlanCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ImprovementPlan $plan,
    ) {}
}
