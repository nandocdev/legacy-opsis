<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class KinshipDeclaration extends BaseModel
{
    protected $fillable = [
        'declarant_employee_id', 'related_employee_id', 'relationship_type', 'degree', 'is_sobreviniente',
    ];

    protected $casts = [
        'degree' => 'integer',
        'is_sobreviniente' => 'boolean',
    ];
}
