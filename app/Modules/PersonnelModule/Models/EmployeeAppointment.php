<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class EmployeeAppointment extends BaseModel
{
    protected $fillable = ['employee_id', 'type', 'start_at', 'end_at', 'has_stability'];

    protected $casts = [
        'start_at' => 'date',
        'end_at' => 'date',
        'has_stability' => 'boolean',
    ];
}
