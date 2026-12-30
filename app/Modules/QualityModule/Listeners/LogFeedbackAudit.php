<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Listeners;

use App\Modules\QualityModule\Events\FeedbackAdded;
use App\Shared\Contracts\Audit\AuditWriterInterface;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogFeedbackAudit implements ShouldQueue
{
    public bool $afterCommit = true;

    public function handle(FeedbackAdded $event): void
    {
        app(AuditWriterInterface::class)->log($event->feedback, 'created');
    }
}
