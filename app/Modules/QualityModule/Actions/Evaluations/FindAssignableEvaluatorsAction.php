<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Evaluations;

use App\Modules\CoreModule\Models\User;
use Illuminate\Support\Collection;

final class FindAssignableEvaluatorsAction
{
    /**
     * @return Collection<int, User>
     */
    public function execute(): Collection
    {
        return User::query()
            ->permission('quality.evaluations.evaluate')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
