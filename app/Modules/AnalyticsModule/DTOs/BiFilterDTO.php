<?php

declare(strict_types=1);

namespace App\Modules\AnalyticsModule\DTOs;

/**
 * Filtros comunes BI (Fase 3, 04-dto-specification.md).
 *
 * El DTO no autoriza: Livewire/llamantes reciben filtros crudos y
 * BiPolicy::scopeFilters (Fase 5) inyecta accessibleUnitIds /
 * allowedEmployeeIds antes de ejecutar la Query.
 */
readonly class BiFilterDTO
{
    /**
     * @param  array<int, int>|null  $accessibleUnitIds
     * @param  array<int, int>|null  $allowedEmployeeIds
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public ?int $employeeId = null,
        public ?int $teamId = null,
        public ?int $organizationalUnitId = null,
        public ?int $queueId = null,
        public ?string $skillId = null,
        public string $granularity = 'day',
        public string $interval = '15m',
        public bool $comparePrevious = false,
        public ?array $accessibleUnitIds = null,
        public ?array $allowedEmployeeIds = null,
    ) {}

    /**
     * @throws \InvalidArgumentException
     */
    public function validate(): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->dateFrom) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->dateTo)) {
            throw new \InvalidArgumentException('Las fechas deben tener formato YYYY-MM-DD.');
        }

        if ($this->dateFrom > $this->dateTo) {
            throw new \InvalidArgumentException('La fecha inicial no puede ser posterior a la final.');
        }

        $days = (int) (strtotime($this->dateTo) - strtotime($this->dateFrom)) / 86400 + 1;

        if ($days > 366) {
            throw new \InvalidArgumentException('El rango máximo permitido es 366 días.');
        }

        if (! in_array($this->granularity, ['day', 'week', 'month', 'interval'], true)) {
            throw new \InvalidArgumentException('Granularidad inválida.');
        }

        if (! in_array($this->interval, ['15m', '30m', '60m'], true)) {
            throw new \InvalidArgumentException('Intervalo inválido.');
        }
    }
}
