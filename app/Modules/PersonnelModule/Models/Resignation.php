<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class Resignation extends BaseModel
{
    protected $fillable = ['employee_id', 'requested_at', 'effective_at', 'status', 'decided_at'];

    protected $casts = [
        'requested_at' => 'date',
        'effective_at' => 'date',
        'decided_at' => 'datetime',
    ];
}
