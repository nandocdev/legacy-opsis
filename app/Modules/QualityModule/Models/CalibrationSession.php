<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationType;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CalibrationSession extends BaseModel
{
    protected $table = 'quality_calibration_sessions';

    protected $fillable = [
        'code',
        'title',
        'description',
        'type',
        'status',
        'call_record_id',
        'interaction_id',
        'employee_id',
        'queue_id',
        'source_evaluation_id',
        'form_version_id',
        'facilitator_id',
        'created_by',
        'scheduled_at',
        'started_at',
        'completed_at',
        'cancelled_at',
        'objective',
        'score_threshold',
        'comparison_unlocked_at',
        'closing_notes',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CalibrationType::class,
            'status' => CalibrationSessionStatus::class,
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'comparison_unlocked_at' => 'datetime',
            'score_threshold' => 'integer',
        ];
    }

    public function callRecord(): BelongsTo
    {
        return $this->belongsTo(CallRecord::class, 'call_record_id');
    }

    public function interaction(): BelongsTo
    {
        return $this->belongsTo(Interaction::class, 'interaction_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(CallQueue::class, 'queue_id');
    }

    public function sourceEvaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'source_evaluation_id');
    }

    public function formVersion(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    public function facilitator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'facilitator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(CalibrationParticipant::class, 'calibration_session_id');
    }

    public function activeParticipants(): HasMany
    {
        return $this->participants()->where('status', '!=', 'withdrawn');
    }

    public function eligibleParticipants(): HasMany
    {
        return $this->activeParticipants()->whereIn('role', ['facilitator', 'evaluator']);
    }

    public function submittedParticipants(): HasMany
    {
        return $this->participants()->where('status', 'submitted');
    }

    public function discrepancies(): HasMany
    {
        return $this->hasMany(CalibrationDiscrepancy::class, 'calibration_session_id');
    }

    public function discussionEntries(): HasMany
    {
        return $this->hasMany(CalibrationDiscussionEntry::class, 'calibration_session_id');
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(CalibrationAgreement::class, 'calibration_session_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(CalibrationRecommendation::class, 'calibration_session_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(CalibrationResult::class, 'calibration_session_id');
    }

    public function hasParticipant(int $userId): bool
    {
        return $this->participants()->where('user_id', $userId)->exists();
    }

    public function isVisibleTo(User $user): bool
    {
        if ($this->facilitator_id === $user->id || $this->created_by === $user->id) {
            return true;
        }

        return $this->participants()->where('user_id', $user->id)->exists();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            CalibrationSessionStatus::Completed->value,
            CalibrationSessionStatus::Cancelled->value,
        ]);
    }
}
