<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs\Intelligence;

final readonly class QualityRiskSignalDTO
{
    /**
     * @param  array<int, string>  $evidenceEvaluationIds
     */
    public function __construct(
        public string $id,
        public string $signalType,
        public string $severity,
        public string $entityType,
        public int|string|null $entityId,
        public string $entityLabel,
        public string $period,
        public string $observedMetric,
        public string $baseline,
        public string $rule,
        public string $explanation,
        public array $evidenceEvaluationIds,
        public string $detectedAt,
        public string $scopeApplied,
    ) {}
}
