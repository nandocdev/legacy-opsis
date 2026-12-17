<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Models;

use App\Shared\Models\BaseModel;

class OvertimeRequest extends BaseModel
{
    protected $fillable = [
        'employee_id', 'work_date', 'minutes', 'monthly_salary', 'mode', 'status', 'approved_by', 'authorized_at', 'paid_at',
    ];

    protected $casts = [
        'work_date' => 'date',
        'monthly_salary' => 'decimal:2',
        'authorized_at' => 'datetime',
        'paid_at' => 'datetime',
    ];
}
