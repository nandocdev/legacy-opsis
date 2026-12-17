<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Console\Commands;

use App\Modules\QualityModule\Actions\Import\ImportLegacyDatasetAction;
use Illuminate\Console\Command;

class ImportLegacyDatasetCommand extends Command
{
    protected $signature = 'quality:import-legacy
        {--path= : Directorio con los CSV legacy (default: docs/qa_database)}
        {--only= : Secciones separadas por coma: forms,people,evaluations,calibration}
        {--limit= : Máximo de evaluaciones / sesiones a importar}
        {--dry-run : Cuenta sin escribir}';

    protected $description = 'Importa el dataset legacy QA (teval, formularios, red flags, colaboradores, calibración) al modelo mixto';

    public function handle(ImportLegacyDatasetAction $importer): int
    {
        $path = (string) ($this->option('path') ?: base_path('docs/qa_database'));
        $only = $this->option('only') !== null
            ? array_values(array_filter(explode(',', (string) $this->option('only'))))
            : [];
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $this->info("Importando dataset legacy desde {$path}...");
        $stats = $importer->execute($path, $only, $limit, (bool) $this->option('dry-run'));

        foreach ($stats as $key => $value) {
            $this->line("  {$key}: {$value}");
        }

        return self::SUCCESS;
    }
}
