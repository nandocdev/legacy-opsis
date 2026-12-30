<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Models;

use App\Modules\CoreModule\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReleaseView extends Model
{
    protected $table = 'user_release_views';

    protected $fillable = [
        'user_id',
        'release_id',
        'viewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'viewed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<ReleaseAnnouncement, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(ReleaseAnnouncement::class, 'release_id');
    }
}
