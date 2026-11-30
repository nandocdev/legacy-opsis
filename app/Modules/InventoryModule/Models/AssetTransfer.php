<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Enums\AssetTransferType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetTransfer extends Model
{
    protected $fillable = [
        'transfer_number',
        'asset_id',
        'transfer_type',
        'status',
        'origin_unit_id',
        'origin_location_id',
        'origin_custodian_employee_id',
        'origin_custodian_unit_id',
        'origin_status',
        'origin_condition',
        'destination_unit_id',
        'destination_location_id',
        'destination_custodian_employee_id',
        'destination_custodian_unit_id',
        'requires_approval',
        'reason',
        'observations',
        'condition_at_transfer',
        'document_file_ids',
        'requested_by',
        'requested_at',
        'approved_by',
        'approved_at',
        'approval_comments',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'executed_by',
        'executed_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'transfer_type' => AssetTransferType::class,
        'status' => AssetTransferStatus::class,
        'requires_approval' => 'boolean',
        'document_file_ids' => 'array',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'executed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [AssetTransferStatus::Pending->value, AssetTransferStatus::Approved->value]);
    }

    public function scopeForAsset(Builder $query, int $assetId): Builder
    {
        return $query->where('asset_id', $assetId);
    }

    public function scopeByStatus(Builder $query, AssetTransferStatus|string $status): Builder
    {
        $value = $status instanceof AssetTransferStatus ? $status->value : $status;

        return $query->where('status', $value);
    }
}
