<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Console\Commands;

use App\Modules\WfmModule\Actions\CalculateDailyOperatorReportAction;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CalculateDailyReports extends Command
{
    protected $signature = 'wfm:calculate-daily-reports
        {--date= : Fecha específica (Y-m-d). Por defecto: ayer}
        {--all : Calcular para todos los días desde --date hasta ayer}';

    protected $description = 'Calcula y almacena reportes diarios de operadores';

    public function handle(CalculateDailyOperatorReportAction $action): int
    {
        $date = $this->option('date') ?: Carbon::yesterday()->toDateString();

        try {
            $start = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (\Throwable) {
            $this->error("Fecha inválida: {$date}. Formato esperado: Y-m-d.");

            return self::FAILURE;
        }

        if ($this->option('all')) {
            $end = Carbon::yesterday()->startOfDay();

            if ($start->gt($end)) {
                $this->warn('La fecha inicial es igual o posterior a ayer: no hay días completos por calcular.');

                return self::SUCCESS;
            }

            $this->info("Calculando reportes de {$start->toDateString()} a {$end->toDateString()}...");

            $hasErrors = false;
            $cursor = $start->copy();

            while ($cursor->lte($end)) {
                $result = $action->executeAll($cursor->toDateString());
                $this->line("  {$cursor->toDateString()}: {$result['success']} ok, {$result['error']} errores");

                $hasErrors = $hasErrors || $result['error'] > 0;
                $cursor->addDay();
            }

            return $hasErrors ? self::FAILURE : self::SUCCESS;
        }

        $this->info("Calculando reportes para {$date}...");
        $result = $action->executeAll($date);
        $this->info("{$result['success']} reportes calculados, {$result['error']} errores.");

        return $result['error'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
