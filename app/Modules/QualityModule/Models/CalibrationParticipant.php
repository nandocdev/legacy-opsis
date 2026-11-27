<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalibrationParticipant extends BaseModel
{
    protected $table = 'quality_calibration_participants';

    protected $fillable = [
        'calibration_session_id',
        'user_id',
        'role',
        'status',
        'evaluation_id',
        'assigned_at',
        'submitted_at',
        'withdrawn_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'role' => CalibrationParticipantRole::class,
            'status' => CalibrationParticipantStatus::class,
            'assigned_at' => 'datetime',
            'submitted_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CalibrationSession::class, 'calibration_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'evaluation_id');
    }

    public function discrepancies(): BelongsToMany
    {
        return $this->belongsToMany(
            CalibrationDiscrepancy::class,
            'quality_calibration_discrepancy_participants',
            'calibration_participant_id',
            'calibration_discrepancy_id',
        )->withTimestamps();
    }

    public function discussionEntries(): HasMany
    {
        return $this->hasMany(CalibrationDiscussionEntry::class, 'calibration_participant_id');
    }

    public function agreementStances(): HasMany
    {
        return $this->hasMany(CalibrationAgreementStance::class, 'calibration_participant_id');
    }

    public function canEvaluate(): bool
    {
        return $this->role->canEvaluate()
            && $this->status === CalibrationParticipantStatus::Assigned;
    }

    public function canWithdraw(): bool
    {
        return $this->status === CalibrationParticipantStatus::Assigned
            && $this->evaluation_id === null;
    }
}
