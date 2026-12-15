<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Enums\AssignmentStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluatorAssignment extends BaseModel
{
    protected $table = 'quality_evaluator_assignments';

    protected $fillable = [
        'evaluator_user_id',
        'team_id',
        'period_start',
        'period_end',
        'target_evaluations',
        'assigned_by_user_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'target_evaluations' => 'integer',
            'status' => AssignmentStatus::class,
        ];
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_user_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', AssignmentStatus::Active->value);
    }

    public function scopeEffectiveOn(Builder $query, string $date): Builder
    {
        return $query->active()
            ->where('period_start', '<=', $date)
            ->where('period_end', '>=', $date);
    }

    public function isEffectiveOn(string $date): bool
    {
        return $this->status === AssignmentStatus::Active
            && $this->period_start?->toDateString() <= $date
            && $this->period_end?->toDateString() >= $date;
    }
}
