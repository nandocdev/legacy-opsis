<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Models;

use App\Modules\CoreModule\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftSwapRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'requester_id',
        'recipient_id',
        'start_date',
        'end_date',
        'status',
        'reason',
        'requester_assignment_snapshot',
        'recipient_assignment_snapshot',
        'processed_at',
        'processed_by_user_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'requester_assignment_snapshot' => 'array',
        'recipient_assignment_snapshot' => 'array',
        'processed_at' => 'datetime',
    ];

    /**
     * Accesor para mantener compatibilidad si se consulta 'requested_date'
     */
    public function getRequestedDateAttribute()
    {
        return $this->start_date;
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ShiftSwapApproval::class);
    }
}
