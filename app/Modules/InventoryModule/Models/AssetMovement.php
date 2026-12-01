<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Enums\AssetMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'asset_id',
        'movement_type',
        'occurred_at',
        'performed_by',
        'source_unit_id',
        'destination_unit_id',
        'source_location_id',
        'destination_location_id',
        'previous_status',
        'new_status',
        'previous_condition',
        'new_condition',
        'reference_type',
        'reference_id',
        'description',
        'metadata',
    ];

    protected $casts = [
        'movement_type' => AssetMovementType::class,
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
