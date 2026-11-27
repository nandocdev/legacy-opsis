<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Coaching;

use App\Modules\CoreModule\Models\User;
use Illuminate\Support\Collection;

final class FindCoachingOwnersAction
{
    /**
     * @return Collection<int, User>
     */
    public function execute(): Collection
    {
        return User::whereHas('roles', fn ($query) => $query->whereIn('name', [
            'admin',
            'quality-admin',
            'quality-coordinator',
            'quality-supervisor',
            'supervisor',
            'coordinator',
        ]))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
