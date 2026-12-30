<?php

declare(strict_types=1);

namespace App\Modules\AuditModule\Services;

use App\Modules\AuditModule\Models\AuditLog;
use App\Shared\Contracts\Audit\AuditWriterInterface;

class AuditWriterService implements AuditWriterInterface
{
    public function record(array $attributes): void
    {
        AuditLog::create($attributes);
    }
}
