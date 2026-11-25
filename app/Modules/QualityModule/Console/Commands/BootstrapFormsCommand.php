<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Console\Commands;

use App\Modules\QualityModule\Actions\Forms\BootstrapFormsFromQueueCriteriaAction;
use Illuminate\Console\Command;

class BootstrapFormsCommand extends Command
{
    protected $signature = 'quality:bootstrap-forms';

    protected $description = 'Genera formularios versionados desde quality_queue_criteria (idempotente).';

    public function handle(BootstrapFormsFromQueueCriteriaAction $action): int
    {
        $stats = $action->execute();

        $this->info('Bootstrap de formularios QA completado:');
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Formularios creados', $stats['forms_created']],
                ['Versiones creadas', $stats['versions_created']],
                ['Formularios publicados', $stats['forms_published']],
                ['Colas configuradas', $stats['queues_configured']],
            ],
        );

        return self::SUCCESS;
    }
}
