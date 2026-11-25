<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CommitmentStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImprovementPlanAction extends BaseModel
{
    protected $table = 'quality_improvement_plan_actions';

    protected $fillable = [
        'improvement_plan_id',
        'description',
        'owner_id',
        'due_date',
        'status',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => CommitmentStatus::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ImprovementPlan::class, 'improvement_plan_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
