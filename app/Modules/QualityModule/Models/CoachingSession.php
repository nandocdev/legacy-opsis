<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\CoachingStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoachingSession extends BaseModel
{
    protected $table = 'quality_coaching_sessions';

    protected $fillable = [
        'evaluation_id',
        'employee_id',
        'owner_id',
        'status',
        'scheduled_at',
        'completed_at',
        'follow_up_at',
        'strengths',
        'opportunities',
        'supervisor_notes',
        'agreements',
        'agent_acknowledged',
        'acknowledged_at',
        'closed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CoachingStatus::class,
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'follow_up_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'closed_at' => 'datetime',
            'agent_acknowledged' => 'boolean',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'evaluation_id');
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

    public function criteria(): BelongsToMany
    {
        return $this->belongsToMany(
            EvaluationScore::class,
            'quality_coaching_session_criteria',
            'coaching_session_id',
            'evaluation_score_id',
        )->withTimestamps();
    }

    public function redFlags(): BelongsToMany
    {
        return $this->belongsToMany(
            RedFlagCriteria::class,
            'quality_coaching_session_red_flags',
            'coaching_session_id',
            'red_flag_criteria_id',
        )->withTimestamps();
    }

    public function commitments(): HasMany
    {
        return $this->hasMany(CoachingCommitment::class, 'coaching_session_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(CoachingSessionFollowUp::class, 'coaching_session_id')->latest('followed_up_at');
    }

    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(
            ImprovementPlan::class,
            'quality_improvement_plan_sessions',
            'coaching_session_id',
            'improvement_plan_id',
        )->withTimestamps();
    }

    public function openCommitments(): HasMany
    {
        return $this->commitments()->whereIn('status', ['pending', 'in_progress']);
    }
}
