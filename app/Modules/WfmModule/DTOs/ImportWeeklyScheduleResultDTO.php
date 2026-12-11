<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\DTOs;

/**
 * Resultado de una importación semanal aplicada.
 *
 * Separa "procesado" (filas válidas en previsualización) de "aplicado"
 * (asignaciones efectivamente persistidas y verificadas).
 */
final readonly class ImportWeeklyScheduleResultDTO
{
    /**
     * @param  array<int>  $days
     * @param  array<int>  $employeeIds
     * @param  array<int, array{usuario: string, motivo: string}>  $skipped
     */
    public function __construct(
        public int $weekId,
        public array $days,
        public int $created = 0,
        public int $updated = 0,
        public array $skipped = [],
        public array $employeeIds = [],
        public int $verifiedAssignments = 0,
        public int $verifiedEmployees = 0,
    ) {}

    public function appliedRows(): int
    {
        return $this->created + $this->updated;
    }

    public function skippedCount(): int
    {
        return count($this->skipped);
    }

    public function isFullyVerified(): bool
    {
        return $this->verifiedAssignments >= $this->appliedRows();
    }
}
