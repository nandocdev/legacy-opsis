<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\InventoryModule\Enums\AssetAuditFindingType;
use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Enums\AssetAuditResolutionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAuditItem extends Model
{
    protected $fillable = [
        'audit_id',
        'asset_id',
        'finding_type',
        'expected_code',
        'expected_asset_number',
        'expected_serial_number',
        'expected_description',
        'expected_unit_id',
        'expected_location_id',
        'expected_custodian_employee_id',
        'expected_custodian_unit_id',
        'expected_status',
        'expected_condition',
        'observed_code',
        'observed_serial_number',
        'observed_description',
        'observed_location_id',
        'observed_custodian_employee_id',
        'observed_custodian_unit_id',
        'observed_condition',
        'result',
        'observations',
        'verified_by',
        'verified_at',
        'corrected_by',
        'corrected_at',
        'correction_reason',
        'document_file_ids',
        'resolution_status',
        'corrective_action',
        'corrective_reference_type',
        'corrective_reference_id',
        'resolved_by',
        'resolved_at',
        'resolution_notes',
    ];

    protected $casts = [
        'finding_type' => AssetAuditFindingType::class,
        'result' => AssetAuditItemResult::class,
        'resolution_status' => AssetAuditResolutionStatus::class,
        'document_file_ids' => 'array',
        'verified_at' => 'datetime',
        'corrected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function audit(): BelongsTo
    {
        return $this->belongsTo(AssetAudit::class, 'audit_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function scopeForAudit(Builder $query, int $auditId): Builder
    {
        return $query->where('audit_id', $auditId);
    }

    public function scopeDiscrepancies(Builder $query): Builder
    {
        return $query->whereNotIn('result', [
            AssetAuditItemResult::Pending->value,
            AssetAuditItemResult::Verified->value,
        ]);
    }

    public function isFinding(): bool
    {
        return $this->asset_id === null;
    }
}
