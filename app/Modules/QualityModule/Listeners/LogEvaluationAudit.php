<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Listeners;

use App\Modules\QualityModule\Events\EvaluationCreated;
use App\Shared\Contracts\Audit\AuditWriterInterface;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogEvaluationAudit implements ShouldQueue
{
    public bool $afterCommit = true;

    public function handle(EvaluationCreated $event): void
    {
        app(AuditWriterInterface::class)->log($event->evaluation, 'created');
    }
}
