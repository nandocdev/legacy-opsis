<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\DTOs\Intelligence;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final readonly class AnalyticalContextDTO
{
    public function __construct(
        public string $periodStart,
        public string $periodEnd,
        public string $baselineStart,
        public string $baselineEnd,
        public int $minSampleSize = 5,
        public ?int $queueId = null,
        public ?int $teamId = null,
        public ?int $unitId = null,
        public ?int $employeeId = null,
        public ?string $channelId = null,
        public ?int $viewerId = null,
        public ?string $sourceType = null,
    ) {
        if ($this->periodEnd < $this->periodStart) {
            throw new InvalidArgumentException('La fecha final del período debe ser posterior o igual a la inicial.');
        }

        if ($this->baselineEnd < $this->baselineStart) {
            throw new InvalidArgumentException('La fecha final del período base debe ser posterior o igual a la inicial.');
        }

        if ($this->minSampleSize < 1) {
            throw new InvalidArgumentException('El tamaño mínimo de muestra debe ser al menos 1.');
        }

        if ($this->sourceType !== null && ! in_array($this->sourceType, ['acd', 'manual_clip_with_acd', 'manual_clip_manual_metadata'], true)) {
            throw new InvalidArgumentException('El origen de interacción no es válido.');
        }
    }

    /**
     * @param  array{date_from?: string|null, date_to?: string|null, baseline_from?: string|null, baseline_to?: string|null, min_sample_size?: int|null, queue_id?: int|null, team_id?: int|null, unit_id?: int|null, organizational_unit_id?: int|null, employee_id?: int|null, channel_id?: string|null, source_type?: string|null}  $filters
     */
    public static function fromFilters(array $filters, ?int $viewerId = null): self
    {
        $end = ! empty($filters['date_to'])
            ? CarbonImmutable::parse((string) $filters['date_to'])
            : CarbonImmutable::now();

        $start = ! empty($filters['date_from'])
            ? CarbonImmutable::parse((string) $filters['date_from'])
            : $end->startOfMonth();

        $days = max(1, $start->diffInDays($end) + 1);

        $baselineEnd = ! empty($filters['baseline_to'])
            ? CarbonImmutable::parse((string) $filters['baseline_to'])
            : $start->subDay();

        $baselineStart = ! empty($filters['baseline_from'])
            ? CarbonImmutable::parse((string) $filters['baseline_from'])
            : $baselineEnd->subDays($days - 1);

        return new self(
            periodStart: $start->toDateString(),
            periodEnd: $end->toDateString(),
            baselineStart: $baselineStart->toDateString(),
            baselineEnd: $baselineEnd->toDateString(),
            minSampleSize: isset($filters['min_sample_size']) ? (int) $filters['min_sample_size'] : 5,
            queueId: isset($filters['queue_id']) && $filters['queue_id'] !== '' ? (int) $filters['queue_id'] : null,
            teamId: isset($filters['team_id']) && $filters['team_id'] !== '' ? (int) $filters['team_id'] : null,
            unitId: isset($filters['unit_id']) && $filters['unit_id'] !== ''
                ? (int) $filters['unit_id']
                : (isset($filters['organizational_unit_id']) && $filters['organizational_unit_id'] !== '' ? (int) $filters['organizational_unit_id'] : null),
            employeeId: isset($filters['employee_id']) && $filters['employee_id'] !== '' ? (int) $filters['employee_id'] : null,
            channelId: isset($filters['channel_id']) && $filters['channel_id'] !== '' ? (string) $filters['channel_id'] : null,
            viewerId: $viewerId,
            sourceType: isset($filters['source_type']) && $filters['source_type'] !== '' ? (string) $filters['source_type'] : null,
        );
    }
}
