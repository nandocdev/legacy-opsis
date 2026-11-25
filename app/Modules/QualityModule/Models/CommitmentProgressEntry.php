<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitmentProgressEntry extends BaseModel
{
    protected $table = 'quality_commitment_progress_entries';

    protected $fillable = [
        'coaching_commitment_id',
        'user_id',
        'previous_status',
        'new_status',
        'progress',
        'evidence',
    ];

    protected function casts(): array
    {
        return [
            'previous_status' => CommitmentStatus::class,
            'new_status' => CommitmentStatus::class,
        ];
    }

    public function commitment(): BelongsTo
    {
        return $this->belongsTo(CoachingCommitment::class, 'coaching_commitment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
