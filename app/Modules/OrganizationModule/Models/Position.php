<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Models;

use App\Modules\CoreModule\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo para Positions (Cargos).
 *
 * Representa los cargos dentro de un departamento.
 */
class Position extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'department_id',
        'organizational_unit_id',
        'name',
        'description',
        'position_code',
        'salary',
        'is_active',
    ];

    protected $casts = [
        'salary' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Departamento al que pertenece este cargo (legacy).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Unidad organizacional oficial a la que pertenece este cargo.
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'organizational_unit_id');
    }
}
