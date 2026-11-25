<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\QualityModule\Enums\FindingImpact;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationRedFlag extends BaseModel
{
    protected $table = 'quality_evaluation_red_flags';

    protected $fillable = [
        'evaluation_id',
        'red_flag_criteria_id',
        'impact_type',
        'impact_value',
        'penalty_applied',
    ];

    protected function casts(): array
    {
        return [
            'impact_type' => FindingImpact::class,
            'impact_value' => 'integer',
            'penalty_applied' => 'integer',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'evaluation_id');
    }

    public function redFlagCriteria(): BelongsTo
    {
        return $this->belongsTo(RedFlagCriteria::class, 'red_flag_criteria_id');
    }
}
