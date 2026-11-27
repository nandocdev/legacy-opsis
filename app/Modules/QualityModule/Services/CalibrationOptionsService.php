<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Services;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use Illuminate\Support\Collection;

final class CalibrationOptionsService
{
    /**
     * @return Collection<int, User>
     */
    public function facilitators(): Collection
    {
        return User::permission('quality.calibrations.manage')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public function participants(): Collection
    {
        return User::permission('quality.calibrations.view')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, CallQueue>
     */
    public function queues(): Collection
    {
        return CallQueue::qualityEvaluable()->orderBy('name')->get();
    }
}
