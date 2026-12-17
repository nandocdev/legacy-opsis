<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class PerformanceEvaluation extends BaseModel
{
    protected $fillable = ['employee_id', 'type', 'period_start', 'period_end', 'result', 'evaluator_id'];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
    ];
}
