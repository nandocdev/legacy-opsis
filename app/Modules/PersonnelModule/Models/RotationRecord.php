<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class RotationRecord extends BaseModel
{
    protected $fillable = ['employee_id', 'organizational_unit_id', 'start_at', 'end_at', 'extended', 'status'];

    protected $casts = [
        'start_at' => 'date',
        'end_at' => 'date',
        'extended' => 'boolean',
    ];
}
