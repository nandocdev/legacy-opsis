<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Assignments;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\EvaluatorAssignment;
use App\Modules\QualityModule\Services\QualityAccessService;
use Illuminate\Support\Collection;

final class ResolveEvaluatorTeamsAction
{
    public function __construct(private QualityAccessService $access) {}

    /**
     * Teams vigentes del evaluador en la fecha dada.
     * Global (quality.access.all) → null = sin filtro.
     *
     * @return Collection<int, int>|null
     */
    public function execute(User $user, ?string $date = null): ?Collection
    {
        if ($this->access->hasGlobalScope($user)) {
            return null;
        }

        $date ??= now()->toDateString();

        return EvaluatorAssignment::query()
            ->where('evaluator_user_id', $user->id)
            ->effectiveOn($date)
            ->pluck('team_id')
            ->unique()
            ->values();
    }
}
