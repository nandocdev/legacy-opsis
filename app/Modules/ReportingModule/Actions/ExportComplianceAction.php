<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Actions;

use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exporta cumplimiento RIP mensual reutilizando GetComplianceStatusAction.
 * Patrón Export* existente + AuthorizesReportExport.
 */
final class ExportComplianceAction
{
    use Concerns\AuthorizesReportExport;

    public function __construct(
        private readonly GetComplianceStatusAction $statusAction,
        private readonly GenerateXlsReportAction $xlsAction,
    ) {}

    /**
     * @param  array<int>  $employeeIds
     */
    public function execute(ReportFilterDTO $filters, array $employeeIds): StreamedResponse
    {
        $filters = $this->scopedFilters($filters);

        $year = (int) $filters->dateTo->year;
        $month = (int) $filters->dateTo->month;

        $rows = array_map(
            fn (int $id) => $this->statusAction->execute($id, $year, $month),
            $employeeIds
        );

        return $this->xlsAction->execute(
            array_map(fn (array $r) => [
                (string) $r['employee_id'],
                (string) $r['tardies'],
                (string) $r['absences'],
                (string) $r['unjustified_mandatory'],
                (string) $r['sick_balance'],
                (string) $r['vacation_balance'],
                (string) $r['training_hours_year'],
                $r['training_compliant'] ? 'Sí' : 'No',
                (string) $r['active_sanctions'],
            ], $rows),
            ['Empleado', 'Tardanzas', 'Ausencias', '4ta+ obligatorias', 'Saldo enfermedad', 'Saldo vacaciones', 'Horas capac.', '40h OK', 'Sanciones activas'],
            'cumplimiento-rip',
        );
    }
}
