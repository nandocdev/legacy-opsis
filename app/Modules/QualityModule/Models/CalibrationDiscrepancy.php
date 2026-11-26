<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyStatus;
use App\Modules\QualityModule\Enums\CalibrationDiscrepancyType;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalibrationDiscrepancy extends BaseModel
{
    protected $table = 'quality_calibration_discrepancies';

    protected $fillable = [
        'calibration_session_id',
        'criteria_version_id',
        'red_flag_criteria_id',
        'type',
        'status',
        'fingerprint',
        'title',
        'description',
        'observed_values',
        'difference',
        'detected_at',
        'detected_by',
        'resolution_type',
        'resolution',
        'resolution_justification',
        'resolved_by',
        'resolved_at',
        'discussion_started_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => CalibrationDiscrepancyType::class,
            'status' => CalibrationDiscrepancyStatus::class,
            'observed_values' => 'array',
            'difference' => 'array',
            'detected_at' => 'datetime',
            'resolution_type' => CalibrationOutcome::class,
            'resolved_at' => 'datetime',
            'discussion_started_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CalibrationSession::class, 'calibration_session_id');
    }

    public function criteriaVersion(): BelongsTo
    {
        return $this->belongsTo(CriteriaVersion::class, 'criteria_version_id');
    }

    public function redFlagCriteria(): BelongsTo
    {
        return $this->belongsTo(RedFlagCriteria::class, 'red_flag_criteria_id');
    }

    public function detector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'detected_by');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(
            CalibrationParticipant::class,
            'quality_calibration_discrepancy_participants',
            'calibration_discrepancy_id',
            'calibration_participant_id',
        )->withTimestamps();
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CalibrationDiscussionEntry::class, 'calibration_discrepancy_id')->orderBy('created_at');
    }

    public function agreements(): BelongsToMany
    {
        return $this->belongsToMany(
            CalibrationAgreement::class,
            'quality_calibration_agreement_discrepancies',
            'calibration_discrepancy_id',
            'calibration_agreement_id',
        )->withTimestamps();
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
