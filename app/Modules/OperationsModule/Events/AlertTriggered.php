<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Events;

use App\Modules\OperationsModule\Alerts\Models\AlertEvent;
use App\Modules\OperationsModule\Alerts\Models\AlertRule;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Evento de dominio: alerta operacional activada/re-disparada por el motor de alertas.
// Despachado desde BaseAlertEvaluator::trigger() (punto real de integración, NTF-026).
class AlertTriggered
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public AlertEvent $alertEvent,
        public AlertRule $rule,
        public array $data = [],
    ) {}
}
