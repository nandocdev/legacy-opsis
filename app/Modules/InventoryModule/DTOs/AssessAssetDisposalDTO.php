<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\DTOs;

readonly class AssessAssetDisposalDTO
{
    public function __construct(
        public int $disposalId,
        public string $assessmentNotes,
        public string $assessmentRecommendation,
        public int $assessedBy,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            disposalId: (int) $data['disposal_id'],
            assessmentNotes: trim((string) ($data['assessment_notes'] ?? '')),
            assessmentRecommendation: (string) ($data['assessment_recommendation'] ?? ''),
            assessedBy: (int) $data['assessed_by'],
        );
    }
}
