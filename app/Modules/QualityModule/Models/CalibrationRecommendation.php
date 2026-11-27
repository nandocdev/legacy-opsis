<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationRecommendationPriority;
use App\Modules\QualityModule\Enums\CalibrationRecommendationStatus;
use App\Modules\QualityModule\Enums\CalibrationRecommendationType;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CalibrationRecommendation extends BaseModel
{
    protected $table = 'quality_calibration_recommendations';

    protected $fillable = [
        'calibration_session_id',
        'criteria_version_id',
        'type',
        'title',
        'description',
        'reason',
        'priority',
        'status',
        'follow_up_user_id',
        'follow_up_at',
        'observations',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CalibrationRecommendationType::class,
            'priority' => CalibrationRecommendationPriority::class,
            'status' => CalibrationRecommendationStatus::class,
            'follow_up_at' => 'datetime',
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

    public function followUpUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'follow_up_user_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function discrepancies(): BelongsToMany
    {
        return $this->belongsToMany(
            CalibrationDiscrepancy::class,
            'quality_calibration_recommendation_discrepancies',
            'calibration_recommendation_id',
            'calibration_discrepancy_id',
        )->withTimestamps();
    }
}
