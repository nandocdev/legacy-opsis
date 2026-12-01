<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAssignment extends Model
{
    protected $fillable = [
        'asset_id',
        'custodian_employee_id',
        'custodian_unit_id',
        'organizational_unit_id',
        'location_id',
        'assigned_at',
        'ended_at',
        'assigned_by',
        'received_by',
        'ended_by',
        'condition_at_assignment',
        'condition_at_return',
        'end_reason',
        'observations',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('ended_at');
    }

    public function scopeForAsset(Builder $query, int $assetId): Builder
    {
        return $query->where('asset_id', $assetId);
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }
}
