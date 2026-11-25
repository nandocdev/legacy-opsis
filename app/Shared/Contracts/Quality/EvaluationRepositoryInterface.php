<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Quality;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Pagination\LengthAwarePaginator;

interface EvaluationRepositoryInterface
{
    /**
     * @param  array{fecha_desde?: string|null, fecha_hasta?: string|null, queue_id?: int|null, evaluator_id?: int|null, employee_id?: int|null, team_id?: int|null, channel_id?: string|null, classification?: string|null, has_redflag?: bool|null, status?: string|null, scope?: string|null, search?: string|null}  $filters
     */
    public function paginated(array $filters, string $sortField = 'dteval', string $sortDirection = 'desc', ?User $viewer = null): LengthAwarePaginator;

    public function find(string $id): ?Evaluation;

    public function avgScoreByQueue(int $queueId): float;

    public function countByStatus(string $status): int;
}
