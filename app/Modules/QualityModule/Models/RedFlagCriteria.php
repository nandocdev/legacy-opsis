<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\QualityModule\Enums\FindingImpact;
use App\Shared\Models\BaseModel;

class RedFlagCriteria extends BaseModel
{
    protected $table = 'quality_red_flag_criteria';

    protected $fillable = [
        'criterio_text',
        'perdida',
        'impact_type',
        'impact_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'perdida' => 'integer',
            'impact_type' => FindingImpact::class,
            'impact_value' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
