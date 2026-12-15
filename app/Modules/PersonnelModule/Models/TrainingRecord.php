<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class TrainingRecord extends BaseModel
{
    protected $fillable = [
        'employee_id', 'year', 'hours', 'activity_type', 'sponsored',
        'completed_at', 'certificate_due_at', 'certificate_path', 'certified_by', 'certified_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'hours' => 'decimal:2',
        'sponsored' => 'boolean',
        'completed_at' => 'date',
        'certificate_due_at' => 'date',
        'certified_at' => 'datetime',
    ];
}
