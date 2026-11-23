<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Actions;

use App\Modules\CoreModule\Models\User;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class GenerateXlsReportAction
{
    /**
     * Genera un archivo CSV real (UTF-8) compatible con Excel.
     *
     * El nombre del método/acción se conserva por compatibilidad interna; el
     * formato entregado ya no es HTML con extensión .xls.
     */
    public function execute(array $rows, array $headers, string $filename): StreamedResponse
    {
        Gate::authorize('reports.export', User::class);

        return response()->streamDownload(
            function () use ($rows, $headers): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    return;
                }

                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, array_map($this->sanitizeCell(...), $headers), ',', '"', '');

                foreach ($rows as $row) {
                    $cells = is_array($row) ? $row : [$row];
                    fputcsv($output, array_map($this->sanitizeCell(...), $cells), ',', '"', '');
                }

                fclose($output);
            },
            "{$filename}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * Evita inyección de fórmulas al abrir el CSV en Excel/LibreOffice.
     */
    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
