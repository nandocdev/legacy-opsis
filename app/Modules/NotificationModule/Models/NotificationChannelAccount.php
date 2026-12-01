<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Models;

use App\Modules\CoreModule\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// NTF-007: Vinculación OPSIS ↔ identidad externa (tabla notification_channel_accounts).
// La unicidad parcial de cuentas activas la garantiza PostgreSQL, no este modelo.
class NotificationChannelAccount extends Model
{
    protected $table = 'notification_channel_accounts';

    protected $fillable = [
        'user_id',
        'channel',
        'external_user_id',
        'external_email',
        'is_verified',
        'is_active',
        'linked_at',
        'verified_at',
        'unlinked_at',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
        'linked_at' => 'datetime',
        'verified_at' => 'datetime',
        'unlinked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
