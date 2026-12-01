<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Models;

use App\Modules\CoreModule\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// NTF-019: Desafío de vinculación. Solo contiene el hash del código, nunca el código.
class NotificationLinkChallenge extends Model
{
    protected $table = 'notification_link_challenges';

    protected $fillable = [
        'user_id',
        'channel',
        'code_hash',
        'expires_at',
        'attempts',
        'max_attempts',
        'consumed_at',
        'revoked_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUsable(): bool
    {
        return $this->consumed_at === null
            && $this->revoked_at === null
            && $this->attempts < $this->max_attempts
            && $this->expires_at->isFuture();
    }
}
