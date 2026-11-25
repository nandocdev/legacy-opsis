<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cursor de sincronización persistente para procesos ETL.
 *
 * Reemplaza el checkpoint en Cache (con TTL): si el cache se pierde, el ETL
 * retrocede a la ventana por defecto y se pierde información silenciosamente.
 */
class SyncCheckpoint extends Model
{
    public const CUIC_ETL = 'cuic.etl';

    protected $table = 'sync_checkpoints';

    protected $fillable = [
        'source',
        'cursor_at',
        'last_run_at',
        'metadata',
    ];

    protected $casts = [
        'cursor_at' => 'immutable_datetime',
        'last_run_at' => 'immutable_datetime',
        'metadata' => 'array',
    ];
}
