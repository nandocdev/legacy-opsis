<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\InventoryModule\Enums\AssetAuditScope;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetAudit extends Model
{
    protected $fillable = [
        'audit_number',
        'name',
        'description',
        'scope_type',
        'scope_unit_id',
        'scope_location_id',
        'scope_asset_ids',
        'status',
        'scheduled_at',
        'started_at',
        'completed_at',
        'approved_at',
        'closed_at',
        'cancelled_at',
        'responsible_user_id',
        'created_by',
        'started_by',
        'reviewed_by',
        'approved_by',
        'closed_by',
        'cancelled_by',
        'approval_comments',
        'rejection_reason',
        'cancellation_reason',
        'observations',
    ];

    protected $casts = [
        'scope_type' => AssetAuditScope::class,
        'status' => AssetAuditStatus::class,
        'scope_asset_ids' => 'array',
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'approved_at' => 'datetime',
        'closed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(AssetAuditItem::class, 'audit_id')->orderBy('id');
    }

    public function scopeByStatus(Builder $query, AssetAuditStatus|string $status): Builder
    {
        $value = $status instanceof AssetAuditStatus ? $status->value : $status;

        return $query->where('status', $value);
    }
}
