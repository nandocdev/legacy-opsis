<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class DisciplinaryCase extends BaseModel
{
    protected $fillable = [
        'employee_id', 'sanction_id', 'known_at', 'firm_at',
        'sanction_applied', 'discharge_text', 'discharge_at', 'status', 'in_record',
    ];

    protected $casts = [
        'known_at' => 'date',
        'firm_at' => 'date',
        'discharge_at' => 'datetime',
        'in_record' => 'boolean',
    ];
}
