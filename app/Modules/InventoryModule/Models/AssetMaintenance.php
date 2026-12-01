<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\InventoryModule\Enums\AssetMaintenancePriority;
use App\Modules\InventoryModule\Enums\AssetMaintenanceResult;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Enums\AssetMaintenanceType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMaintenance extends Model
{
    protected $fillable = [
        'maintenance_number',
        'asset_id',
        'maintenance_type',
        'status',
        'priority',
        'origin_unit_id',
        'origin_location_id',
        'origin_custodian_employee_id',
        'origin_custodian_unit_id',
        'origin_status',
        'origin_condition',
        'requested_by',
        'requested_at',
        'scheduled_at',
        'scheduled_by',
        'received_at',
        'received_by',
        'started_at',
        'started_by',
        'completed_at',
        'completed_by',
        'closed_at',
        'closed_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'technician_user_id',
        'provider_name',
        'problem_description',
        'diagnosis',
        'is_repairable',
        'requires_parts',
        'recommendations',
        'work_performed',
        'spare_parts_used',
        'condition_at_receipt',
        'condition_at_completion',
        'condition_at_close',
        'result',
        'result_status',
        'estimated_cost',
        'labor_cost',
        'materials_cost',
        'external_cost',
        'actual_cost',
        'currency',
        'observations',
        'document_file_ids',
    ];

    protected $casts = [
        'maintenance_type' => AssetMaintenanceType::class,
        'status' => AssetMaintenanceStatus::class,
        'priority' => AssetMaintenancePriority::class,
        'result' => AssetMaintenanceResult::class,
        'result_status' => AssetStatus::class,
        'is_repairable' => 'boolean',
        'requires_parts' => 'boolean',
        'document_file_ids' => 'array',
        'requested_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'received_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'estimated_cost' => 'decimal:2',
        'labor_cost' => 'decimal:2',
        'materials_cost' => 'decimal:2',
        'external_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            AssetMaintenanceStatus::Closed->value,
            AssetMaintenanceStatus::Cancelled->value,
        ]);
    }

    public function scopeForAsset(Builder $query, int $assetId): Builder
    {
        return $query->where('asset_id', $assetId);
    }

    public function scopeByStatus(Builder $query, AssetMaintenanceStatus|string $status): Builder
    {
        $value = $status instanceof AssetMaintenanceStatus ? $status->value : $status;

        return $query->where('status', $value);
    }
}
