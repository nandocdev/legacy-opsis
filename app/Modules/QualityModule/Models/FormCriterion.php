<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormCriterion extends BaseModel
{
    protected $table = 'quality_form_criteria';

    protected $fillable = [
        'form_section_id',
        'criteria_version_id',
        'orden',
        'weight',
        'comments_required',
        'evidence_required',
        'allow_no_aplica',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'weight' => 'integer',
            'comments_required' => 'boolean',
            'evidence_required' => 'boolean',
            'allow_no_aplica' => 'boolean',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(FormSection::class, 'form_section_id');
    }

    public function criteriaVersion(): BelongsTo
    {
        return $this->belongsTo(CriteriaVersion::class, 'criteria_version_id');
    }

    public function effectiveWeight(): int
    {
        return (int) ($this->weight ?? $this->criteriaVersion?->puntaje ?? 0);
    }
}
