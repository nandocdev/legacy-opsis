<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Models;

use App\Shared\Models\BaseModel;

class SickLeaveLedger extends BaseModel
{
    protected $fillable = ['employee_id', 'year', 'accrued_days', 'consumed_days'];

    protected $casts = [
        'year' => 'integer',
        'accrued_days' => 'decimal:2',
        'consumed_days' => 'decimal:2',
    ];

    public function getBalanceDaysAttribute(): float
    {
        return (float) $this->accrued_days - (float) $this->consumed_days;
    }
}
