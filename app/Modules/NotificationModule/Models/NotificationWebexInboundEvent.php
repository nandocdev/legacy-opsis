<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Models;

use Illuminate\Database\Eloquent\Model;

// NTF-019: Eventos entrantes de Webex procesados. Sin PII más allá de la necesaria
// para trazabilidad operativa (person_id/email del remitente).
class NotificationWebexInboundEvent extends Model
{
    protected $table = 'notification_webex_inbound_events';

    protected $fillable = [
        'webex_message_id',
        'person_id',
        'person_email',
        'room_id',
        'room_type',
        'code_matched',
        'processed_at',
        'error',
    ];

    protected $casts = [
        'code_matched' => 'boolean',
        'processed_at' => 'datetime',
    ];
}
