<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationStance;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalibrationAgreementStance extends BaseModel
{
    protected $table = 'quality_calibration_agreement_stances';

    protected $fillable = [
        'calibration_agreement_id',
        'calibration_participant_id',
        'stance',
        'justification',
        'recorded_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'stance' => CalibrationStance::class,
            'responded_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(CalibrationAgreement::class, 'calibration_agreement_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(CalibrationParticipant::class, 'calibration_participant_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
