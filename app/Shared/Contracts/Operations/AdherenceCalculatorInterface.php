<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Operations;

use Carbon\CarbonInterface;

/**
 * Cálculo de adherencia real para una jornada.
 *
 * Contrato compartido para evitar dependencias circulares entre módulos:
 * WfmModule consume la implementación de OperationsModule sin referenciarla.
 */
interface AdherenceCalculatorInterface
{
    /**
     * @return array{percentage: float, scheduled_seconds: int, adherent_seconds: int}
     */
    public function forEmployeeOnDate(int $employeeId, CarbonInterface $date): array;
}
