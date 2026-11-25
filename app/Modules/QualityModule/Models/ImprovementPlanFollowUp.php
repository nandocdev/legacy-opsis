<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImprovementPlanFollowUp extends BaseModel
{
    protected $table = 'quality_improvement_plan_follow_ups';

    protected $fillable = [
        'improvement_plan_id',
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

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ImprovementPlan::class, 'improvement_plan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
