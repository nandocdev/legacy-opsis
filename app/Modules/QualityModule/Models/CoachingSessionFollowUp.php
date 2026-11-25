<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachingSessionFollowUp extends BaseModel
{
    protected $table = 'quality_coaching_session_follow_ups';

    protected $fillable = [
        'coaching_session_id',
        'user_id',
        'followed_up_at',
        'progress',
        'observations',
        'evidence',
        'next_action',
    ];

    protected function casts(): array
    {
        return [
            'followed_up_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CoachingSession::class, 'coaching_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
