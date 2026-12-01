<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetCustodianType;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'asset_number',
        'category_id',
        'brand_id',
        'description',
        'model',
        'serial_number',
        'organizational_unit_id',
        'location_id',
        'custodian_type',
        'custodian_employee_id',
        'custodian_unit_id',
        'status',
        'condition',
        'acquisition_date',
        'acquisition_value',
        'currency',
        'observations',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => AssetStatus::class,
        'condition' => AssetCondition::class,
        'custodian_type' => AssetCustodianType::class,
        'acquisition_date' => 'date',
        'acquisition_value' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(AssetBrand::class, 'brand_id');
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'organizational_unit_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(AssetLocation::class, 'location_id');
    }

    public function custodianEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'custodian_employee_id');
    }

    public function custodianUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'custodian_unit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(AssetMovement::class, 'asset_id')->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', AssetStatus::Retired->value);
    }

    public function scopeByStatus(Builder $query, AssetStatus|string $status): Builder
    {
        $value = $status instanceof AssetStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    public function isAssignable(): bool
    {
        return $this->status === AssetStatus::Available;
    }
}
