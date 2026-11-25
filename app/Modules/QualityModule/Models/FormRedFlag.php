<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormRedFlag extends BaseModel
{
    protected $table = 'quality_form_red_flags';

    protected $fillable = [
        'form_version_id',
        'red_flag_criteria_id',
    ];

    public function formVersion(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    public function redFlagCriteria(): BelongsTo
    {
        return $this->belongsTo(RedFlagCriteria::class, 'red_flag_criteria_id');
    }
}
