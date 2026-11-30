<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Modules\CoreModule\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSupervisor extends Model
{
    use Auditable;

    protected $fillable = [
        'employee_id',
        'supervisor_employee_id',
        'valid_from',
        'valid_until',
        'assigned_by',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_until' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_employee_id');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('valid_until');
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
}
