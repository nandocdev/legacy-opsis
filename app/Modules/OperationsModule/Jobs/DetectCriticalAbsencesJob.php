<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Jobs;

use App\Modules\OperationsModule\Actions\DetectAbandonmentRiskAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job diario RIP Arts. 15/136: alerta temprana de abandono y patrón lunes/viernes.
 */
final class DetectCriticalAbsencesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $employeeId) {}

    public function handle(DetectAbandonmentRiskAction $action): void
    {
        $result = $action->execute($this->employeeId);

        if ($result['is_abandonment'] || $result['monday_friday_risk']) {
            Log::warning('RIP alerta crítica de asistencia', [
                'employee_id' => $this->employeeId,
                ...$result,
            ]);
        }
    }
}
