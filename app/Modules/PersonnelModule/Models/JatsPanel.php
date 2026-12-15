<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class JatsPanel extends BaseModel
{
    protected $fillable = ['case_id', 'member_employee_ids', 'designated_at', 'expires_at', 'approvals', 'status'];

    protected $casts = [
        'member_employee_ids' => 'array',
        'designated_at' => 'date',
        'expires_at' => 'date',
    ];
}
