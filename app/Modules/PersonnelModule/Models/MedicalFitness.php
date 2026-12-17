<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class MedicalFitness extends BaseModel
{
    protected $table = 'medical_fitness';

    protected $fillable = ['employee_id', 'type', 'evaluated_at', 'fit', 'next_due_at'];

    protected $casts = [
        'evaluated_at' => 'date',
        'next_due_at' => 'date',
        'fit' => 'boolean',
    ];
}
