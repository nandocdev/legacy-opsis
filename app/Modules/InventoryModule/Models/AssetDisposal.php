<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\InventoryModule\Enums\AssetDisposalMethod;
use App\Modules\InventoryModule\Enums\AssetDisposalReason;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDisposal extends Model
{
    protected $fillable = [
        'disposal_number',
        'asset_id',
        'status',
        'reason',
        'method',
        'justification',
        'origin_code',
        'origin_asset_number',
        'origin_serial_number',
        'origin_description',
        'origin_category_id',
        'origin_brand_id',
        'origin_status',
        'origin_condition',
        'origin_unit_id',
        'origin_location_id',
        'origin_custodian_employee_id',
        'origin_custodian_unit_id',
        'requested_by',
        'requested_at',
        'submitted_by',
        'submitted_at',
        'review_started_by',
        'review_started_at',
        'assessment_by',
        'assessment_at',
        'assessment_notes',
        'assessment_recommendation',
        'approved_by',
        'approved_at',
        'approval_comments',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
        'executed_by',
        'executed_at',
        'effective_at',
        'source_maintenance_id',
        'source_finding_id',
        'document_file_ids',
        'observations',
    ];

    protected $casts = [
        'status' => AssetDisposalStatus::class,
        'reason' => AssetDisposalReason::class,
        'method' => AssetDisposalMethod::class,
        'document_file_ids' => 'array',
        'requested_at' => 'datetime',
        'submitted_at' => 'datetime',
        'review_started_at' => 'datetime',
        'assessment_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'executed_at' => 'datetime',
        'effective_at' => 'datetime',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            AssetDisposalStatus::Executed->value,
            AssetDisposalStatus::Rejected->value,
            AssetDisposalStatus::Cancelled->value,
        ]);
    }

    public function scopeForAsset(Builder $query, int $assetId): Builder
    {
        return $query->where('asset_id', $assetId);
    }

    public function scopeByStatus(Builder $query, AssetDisposalStatus|string $status): Builder
    {
        $value = $status instanceof AssetDisposalStatus ? $status->value : $status;

        return $query->where('status', $value);
    }
}
