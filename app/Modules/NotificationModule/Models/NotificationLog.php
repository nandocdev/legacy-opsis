<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Models;

use App\Shared\Enums\NotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// NTF-007: Notificación lógica del Registry (tabla notification_logs).
// Sin lógica de negocio; la generación e idempotencia viven en Actions (NTF-012+).
class NotificationLog extends Model
{
    protected $table = 'notification_logs';

    protected $fillable = [
        'type',
        'source_module',
        'event_type',
        'event_key',
        'event_id',
        'context',
        'severity',
        'occurred_at',
        'status',
    ];

    protected $hidden = [
        'context',
    ];

    protected $casts = [
        'type' => NotificationType::class,
        'context' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function recipients(): HasMany
    {
        return $this->hasMany(NotificationLogRecipient::class, 'notification_log_id');
    }
}
