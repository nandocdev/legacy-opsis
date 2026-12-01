<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Models;

use App\Modules\CoreModule\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// NTF-007: Destinatario de una notificación lógica (tabla notification_log_recipients).
// El estado aquí es de procesamiento, no de lectura (la lectura vive en `notifications`).
class NotificationLogRecipient extends Model
{
    protected $table = 'notification_log_recipients';

    protected $fillable = [
        'notification_log_id',
        'user_id',
        'status',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public function notificationLog(): BelongsTo
    {
        return $this->belongsTo(NotificationLog::class, 'notification_log_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NotificationLogDelivery::class, 'notification_log_recipient_id');
    }
}
