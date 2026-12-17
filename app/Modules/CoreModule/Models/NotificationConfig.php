<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationConfig extends Model
{
    protected $fillable = [
        'event_type',
        'label',
        'description',
        'is_enabled',
        'channels',
        'recipient_type',
        'recipient_config',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'channels' => 'array',
            'recipient_config' => 'array',
        ];
    }
}
