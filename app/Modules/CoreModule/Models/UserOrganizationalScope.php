<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Models;

use App\Modules\CoreModule\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserOrganizationalScope extends Model
{
    use Auditable;

    protected $fillable = [
        'user_id',
        'organizational_unit_id',
        'include_descendants',
        'valid_from',
        'valid_until',
        'granted_by',
        'revoked_by',
        'revoked_at',
        'reason',
    ];

    protected $casts = [
        'include_descendants' => 'boolean',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function revokedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function scopeActiveAt(Builder $query, ?string $date = null): Builder
    {
        $targetDate = $date ?? now()->toDateString();

        return $query
            ->whereNull('revoked_at')
            ->whereDate('valid_from', '<=', $targetDate)
            ->where(static function (Builder $sub) use ($targetDate): void {
                $sub->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $targetDate);
            });
    }
}
