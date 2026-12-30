<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Audit;

interface AuditWriterInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes): void;
}
