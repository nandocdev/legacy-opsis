<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Models;

use App\Shared\Models\BaseModel;

class CompensatoryBalance extends BaseModel
{
    protected $fillable = ['employee_id', 'minutes_earned', 'minutes_consumed', 'earned_at', 'expires_at'];

    protected $casts = [
        'earned_at' => 'date',
        'expires_at' => 'date',
    ];

    public function getAvailableMinutesAttribute(): int
    {
        return max(0, (int) $this->minutes_earned - (int) $this->minutes_consumed);
    }
}
