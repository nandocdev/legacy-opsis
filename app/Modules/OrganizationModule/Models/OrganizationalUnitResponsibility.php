<?php

declare(strict_types=1);

namespace App\Modules\OrganizationModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Shared\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de responsables asignados a una unidad organizacional.
 */
class OrganizationalUnitResponsibility extends Model
{
    use Auditable;

    protected $fillable = [
        'organizational_unit_id',
        'employee_id',
        'valid_from',
        'valid_until',
        'assigned_by',
        'reason',
    ];

    protected $casts = [
        'organizational_unit_id' => 'integer',
        'employee_id' => 'integer',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'assigned_by' => 'integer',
    ];

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'organizational_unit_id');
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeActiveAt(Builder $query, ?string $date = null): Builder
    {
        $targetDate = $date ?? now()->toDateString();

        return $query
            ->whereDate('valid_from', '<=', $targetDate)
            ->where(static function (Builder $sub) use ($targetDate): void {
                $sub->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>', $targetDate);
            });
    }

    public function scopeForUnit(Builder $query, int $unitId): Builder
    {
        return $query->where('organizational_unit_id', $unitId);
    }

    public function scopeForEmployee(Builder $query, int $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    public function statusAt(?string $date = null): string
    {
        $targetDate = $date ?? now()->toDateString();
        $from = $this->valid_from->toDateString();
        $until = $this->valid_until?->toDateString();

        if ($from > $targetDate) {
            return 'future';
        }

        if ($until !== null && $until <= $targetDate) {
            return 'expired';
        }

        return 'current';
    }
}
