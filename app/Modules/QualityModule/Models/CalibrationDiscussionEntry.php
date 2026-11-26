<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\CalibrationDiscussionEntryType;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalibrationDiscussionEntry extends BaseModel
{
    protected $table = 'quality_calibration_discussion_entries';

    protected $fillable = [
        'calibration_session_id',
        'calibration_discrepancy_id',
        'calibration_participant_id',
        'author_id',
        'entry_type',
        'body',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'entry_type' => CalibrationDiscussionEntryType::class,
            'metadata' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CalibrationSession::class, 'calibration_session_id');
    }

    public function discrepancy(): BelongsTo
    {
        return $this->belongsTo(CalibrationDiscrepancy::class, 'calibration_discrepancy_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(CalibrationParticipant::class, 'calibration_participant_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
