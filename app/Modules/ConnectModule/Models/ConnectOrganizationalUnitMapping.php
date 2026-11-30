<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Models;

use App\Modules\CoreModule\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ConnectOrganizationalUnitMapping extends Model
{
    use Auditable;

    protected $fillable = [
        'organizational_unit_id',
        'external_source',
        'external_team_id',
        'external_team_name',
        'is_active',
        'last_synced_at',
        'sync_status',
        'metadata',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
        'metadata' => 'array',
    ];
}
