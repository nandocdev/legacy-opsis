<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs;

use Spatie\LaravelData\Data;

final class CreateEvaluationDTO extends Data
{
    /**
     * @param  array<array{criteria_version_id: string, respuesta?: string, puntaje?: int, peso?: int, comentario?: string|null, evidencia?: string|null}>  $scores
     * @param  array<array{red_flag_criteria_id: string}>  $red_flags
     */
    public function __construct(
        public readonly int $queue_id,
        public readonly int $employee_id,
        public readonly int $evaluator_id,
        public readonly ?int $call_record_id = null,
        public readonly ?string $form_version_id = null,
        public readonly ?string $dtcall = null,
        public readonly ?string $tmcall = null,
        public readonly ?string $dteval = null,
        public readonly ?string $tmeval = null,
        public readonly ?string $callobs = null,
        public readonly array $scores = [],
        public readonly array $red_flags = [],
    ) {}
}
