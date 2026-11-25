<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Database\Seeders;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Actions\CsvCriteriaImporter;
use Illuminate\Database\Seeder;

class QualityModuleSeeder extends Seeder
{
    /**
     * Colas del Contact Center habilitadas para evaluación de calidad.
     *
     * @var string[]
     */
    private const QUALITY_EVALUABLE_QUEUES = [
        'CSQ_FARMACIA',
        'CSQ_CANCELACION_CITAS',
        'CSQ_CONFIRMACION_CITAS',
        'CSQ_CENTRO_CONTACTO',
        'CSQ_INFORMACION_GENERAL',
        'CSQ_QUEJAS',
        'CSQ_Outbound_Cobros',
        'CSQ_SIPE',
    ];

    public function run(): void
    {
        $this->markEvaluableQueues();
        $this->importCriteriaFromCsv();
    }

    private function markEvaluableQueues(): void
    {
        $updated = CallQueue::whereIn('name', self::QUALITY_EVALUABLE_QUEUES)
            ->update(['is_quality_evaluable' => true]);

        $this->command?->info(sprintf('✓ %d colas habilitadas para calidad', $updated));
    }

    private function importCriteriaFromCsv(): void
    {
        $stats = app(CsvCriteriaImporter::class)->execute();

        $this->command?->info(sprintf('✓ %d criterios importados desde CSVs', $stats['criteria']));
        $this->command?->info(sprintf('✓ %d red flags importadas desde CSVs', $stats['red_flags']));
    }
}
