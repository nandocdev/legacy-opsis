<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use Spatie\LaravelData\Data;

final class CreateImprovementPlanDTO extends Data
{
    /**
     * @param  array<int, string>  $evaluationIds
     * @param  array<int, string>  $coachingSessionIds
     * @param  array<int, array{description: string, owner_id: int, due_date?: string|null, notes?: string|null}>  $actions
     */
    public function __construct(
        public readonly int $employee_id,
        public readonly int $owner_id,
        public readonly int $created_by,
        public readonly string $title,
        public readonly string $problem,
        public readonly string $objective,
        public readonly string $indicator,
        public readonly ?string $initial_value = null,
        public readonly ?string $target_value = null,
        public readonly ?string $start_date = null,
        public readonly ?string $due_date = null,
        public readonly array $evaluationIds = [],
        public readonly array $coachingSessionIds = [],
        public readonly array $actions = [],
    ) {}
}
