<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// NTF-007: Entrega lógica por (destinatario, canal) — tabla notification_log_deliveries.
// Los reintentos actualizan esta misma fila (DEC-003); sin lógica de envío aquí.
class NotificationLogDelivery extends Model
{
    protected $table = 'notification_log_deliveries';

    protected $fillable = [
        'notification_log_recipient_id',
        'channel',
        'status',
        'attempts',
        'next_retry_at',
        'sent_at',
        'delivered_at',
        'failed_at',
        'external_message_id',
        'last_error',
        'response',
    ];

    protected $hidden = [
        'response',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'next_retry_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
        'response' => 'array',
    ];

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(NotificationLogRecipient::class, 'notification_log_recipient_id');
    }
}
