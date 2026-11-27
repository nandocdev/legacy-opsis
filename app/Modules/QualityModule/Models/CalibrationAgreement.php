<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationAgreementStatus;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\CalibrationStance;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalibrationAgreement extends BaseModel
{
    protected $table = 'quality_calibration_agreements';

    protected $fillable = [
        'calibration_session_id',
        'criteria_version_id',
        'form_section_id',
        'outcome',
        'status',
        'interpretation',
        'agreed_answer',
        'justification',
        'evidence',
        'observations',
        'recorded_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'outcome' => CalibrationOutcome::class,
            'status' => CalibrationAgreementStatus::class,
            'decided_at' => 'datetime',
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

    public function formSection(): BelongsTo
    {
        return $this->belongsTo(FormSection::class, 'form_section_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function discrepancies(): BelongsToMany
    {
        return $this->belongsToMany(
            CalibrationDiscrepancy::class,
            'quality_calibration_agreement_discrepancies',
            'calibration_agreement_id',
            'calibration_discrepancy_id',
        )->withTimestamps();
    }

    public function stances(): HasMany
    {
        return $this->hasMany(CalibrationAgreementStance::class, 'calibration_agreement_id');
    }

    public function hasAcceptedStance(): bool
    {
        return $this->stances->contains('stance', CalibrationStance::Accepts);
    }

    public function hasDisagreement(): bool
    {
        return $this->stances->contains('stance', CalibrationStance::Disagrees);
    }
}
