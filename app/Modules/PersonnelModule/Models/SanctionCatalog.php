<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Shared\Models\BaseModel;

class SanctionCatalog extends BaseModel
{
    protected $table = 'sanction_catalog';

    protected $fillable = ['code', 'nature', 'first_sanction', 'repeat_sanction', 'direct_dismissal'];

    protected $casts = ['direct_dismissal' => 'boolean'];
}
