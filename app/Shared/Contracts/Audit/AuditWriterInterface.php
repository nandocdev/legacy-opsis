<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Audit;

use Illuminate\Database\Eloquent\Model;

interface AuditWriterInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes): void;

    public function log(Model $model, string $action): void;
}
