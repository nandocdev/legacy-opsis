<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormSection extends BaseModel
{
    protected $table = 'quality_form_sections';

    protected $fillable = [
        'form_version_id',
        'name',
        'description',
        'orden',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'weight' => 'integer',
        ];
    }

    public function formVersion(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(FormCriterion::class, 'form_section_id')->orderBy('orden');
    }

    public function effectiveWeight(): int
    {
        return max(1, (int) ($this->weight ?? 1));
    }
}
