<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Listeners;

use App\Modules\QualityModule\Events\CriteriaVersionCreated;
use App\Shared\Contracts\Audit\AuditWriterInterface;

class LogCriteriaVersionCreated
{
    public function handle(CriteriaVersionCreated $event): void
    {
        app(AuditWriterInterface::class)->log($event->criteriaVersion, 'created');
    }
}
