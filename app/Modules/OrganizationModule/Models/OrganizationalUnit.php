<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Models;

use App\Modules\CoreModule\Concerns\Auditable;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Entidad central de la estructura organizacional y operativa.
 */
class OrganizationalUnit extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'acronym',
        'description',
        'type',
        'sort_order',
        'is_active',
        'head_employee_id',
        'metadata',
    ];

    protected $casts = [
        'type' => OrganizationalUnitType::class,
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'metadata' => 'array',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function responsibilities(): HasMany
    {
        return $this->hasMany(OrganizationalUnitResponsibility::class, 'organizational_unit_id')
            ->orderByDesc('valid_from')
            ->orderByDesc('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRoot(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOfType(Builder $query, OrganizationalUnitType|string $type): Builder
    {
        $value = $type instanceof OrganizationalUnitType ? $type->value : $type;

        return $query->where('type', $value);
    }
}
