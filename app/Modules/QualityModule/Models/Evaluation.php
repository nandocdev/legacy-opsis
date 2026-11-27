<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Enums\CalibrationStatus;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Enums\ReviewStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evaluation extends BaseModel
{
    use SoftDeletes;

    protected $table = 'quality_evaluations';

    protected $attributes = [
        'evaluation_purpose' => 'operational',
    ];

    protected $fillable = [
        'queue_id',
        'call_record_id',
        'form_version_id',
        'evaluation_purpose',
        'employee_id',
        'evaluator_id',
        'dtcall',
        'tmcall',
        'dteval',
        'tmeval',
        'score',
        'score_base',
        'score_final',
        'max_score_applicable',
        'classification',
        'callobs',
        'has_redflag',
        'status',
        'review_status',
        'feedback_status',
        'calibration_status',
        'assigned_to',
        'due_at',
        'reopened_at',
        'reopened_by',
    ];

    protected function casts(): array
    {
        return [
            'dtcall' => 'date',
            'tmcall' => 'datetime',
            'dteval' => 'date',
            'tmeval' => 'datetime',
            'score' => 'integer',
            'score_base' => 'integer',
            'score_final' => 'integer',
            'max_score_applicable' => 'integer',
            'has_redflag' => 'boolean',
            'evaluation_purpose' => EvaluationPurpose::class,
            'status' => EvaluationStatus::class,
            'review_status' => ReviewStatus::class,
            'feedback_status' => FeedbackStatus::class,
            'calibration_status' => CalibrationStatus::class,
            'due_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(CallQueue::class, 'queue_id');
    }

    public function callRecord(): BelongsTo
    {
        return $this->belongsTo(CallRecord::class, 'call_record_id');
    }

    public function formVersion(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EvaluationScore::class, 'evaluation_id');
    }

    public function redFlags(): HasMany
    {
        return $this->hasMany(EvaluationRedFlag::class, 'evaluation_id');
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class, 'evaluation_id');
    }

    public function calibrations(): HasMany
    {
        return $this->hasMany(CalibrationLog::class, 'evaluation_id');
    }

    public function coachingSessions(): HasMany
    {
        return $this->hasMany(CoachingSession::class, 'evaluation_id');
    }

    public function improvementPlans(): BelongsToMany
    {
        return $this->belongsToMany(
            ImprovementPlan::class,
            'quality_improvement_plan_evaluations',
            'evaluation_id',
            'improvement_plan_id',
        )->withTimestamps();
    }

    public function calibrationParticipant(): HasOne
    {
        return $this->hasOne(CalibrationParticipant::class, 'evaluation_id');
    }

    public function sourceCalibrationSessions(): HasMany
    {
        return $this->hasMany(CalibrationSession::class, 'source_evaluation_id');
    }

    public function isOperational(): bool
    {
        return $this->evaluation_purpose === EvaluationPurpose::Operational;
    }

    public function isCalibration(): bool
    {
        return $this->evaluation_purpose === EvaluationPurpose::Calibration;
    }

    public function scopeOperational($query)
    {
        return $query->where('evaluation_purpose', EvaluationPurpose::Operational->value);
    }

    public function scopeCalibration($query)
    {
        return $query->where('evaluation_purpose', EvaluationPurpose::Calibration->value);
    }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->hasAnyRole(['admin', 'wfm', 'director', 'quality-admin', 'quality-coordinator', 'auditor'])) {
            return $query;
        }

        $teamIds = Team::where('supervisor_id', $user->id)->pluck('id');
        $ownTeamId = Employee::where('user_id', $user->id)->value('team_id');

        if ($ownTeamId !== null && $user->hasAnyRole(['coordinator', 'quality-supervisor', 'supervisor'])) {
            $teamIds->push($ownTeamId);
        }

        return $query->where(function ($q) use ($user, $teamIds) {
            $q->where('assigned_to', $user->id)
                ->orWhere(function ($unassignedQuery) use ($user) {
                    $unassignedQuery->whereNull('assigned_to')
                        ->where('evaluator_id', $user->id);
                });

            if ($teamIds->isNotEmpty()) {
                $q->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery->whereIn('team_id', $teamIds));
            }

            // El agente solo ve sus propias evaluaciones completadas.
            $q->orWhere(function ($ownQuery) use ($user) {
                $ownQuery->where('status', EvaluationStatus::Completed->value)
                    ->whereHas('employee', fn ($employeeQuery) => $employeeQuery->where('user_id', $user->id));
            });
        });
    }
}
