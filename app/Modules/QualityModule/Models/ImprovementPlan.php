<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\ImprovementPlanStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImprovementPlan extends BaseModel
{
    protected $table = 'quality_improvement_plans';

    protected $fillable = [
        'employee_id',
        'owner_id',
        'title',
        'problem',
        'objective',
        'indicator',
        'initial_value',
        'target_value',
        'status',
        'start_date',
        'due_date',
        'completed_at',
        'result_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ImprovementPlanStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function evaluations(): BelongsToMany
    {
        return $this->belongsToMany(
            Evaluation::class,
            'quality_improvement_plan_evaluations',
            'improvement_plan_id',
            'evaluation_id',
        )->withTimestamps();
    }

    public function sessions(): BelongsToMany
    {
        return $this->belongsToMany(
            CoachingSession::class,
            'quality_improvement_plan_sessions',
            'improvement_plan_id',
            'coaching_session_id',
        )->withTimestamps();
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ImprovementPlanAction::class, 'improvement_plan_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(ImprovementPlanFollowUp::class, 'improvement_plan_id')->latest('followed_up_at');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(ImprovementVerification::class, 'improvement_plan_id')->latest('verified_at');
    }

    public function commitments(): HasMany
    {
        return $this->hasMany(CoachingCommitment::class, 'improvement_plan_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ImprovementPlanStatus::Draft->value,
            ImprovementPlanStatus::Active->value,
        ]);
    }

    public function isOverdue(): bool
    {
        return $this->status === ImprovementPlanStatus::Active
            && $this->due_date !== null
            && $this->due_date->isPast()
            && ! $this->due_date->isToday();
    }
}
