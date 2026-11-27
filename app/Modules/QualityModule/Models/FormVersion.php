<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Enums\FormStatus;
use App\Shared\Models\BaseModel;
use DomainException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class FormVersion extends BaseModel
{
    protected $table = 'quality_form_versions';

    protected $fillable = [
        'form_id',
        'version',
        'status',
        'min_score',
        'partial_credit_percentage',
        'published_at',
        'published_by',
        'notes',
        'source',
        'source_reference',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => FormStatus::class,
            'min_score' => 'integer',
            'partial_credit_percentage' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(FormSection::class, 'form_version_id')->orderBy('orden');
    }

    public function criteria(): HasManyThrough
    {
        return $this->hasManyThrough(
            FormCriterion::class,
            FormSection::class,
            'form_version_id',
            'form_section_id',
        );
    }

    public function classifications(): HasMany
    {
        return $this->hasMany(FormClassification::class, 'form_version_id')->orderBy('min_score');
    }

    public function redFlags(): HasMany
    {
        return $this->hasMany(FormRedFlag::class, 'form_version_id');
    }

    public function isPublished(): bool
    {
        return $this->status === FormStatus::Published;
    }

    public function isAvailableForNewEvaluations(): bool
    {
        return $this->status === FormStatus::Published;
    }

    public function isValidForExistingEvaluations(): bool
    {
        return $this->published_at !== null
            && in_array($this->status, [
                FormStatus::Published,
                FormStatus::Obsolete,
                FormStatus::Archived,
            ], true);
    }

    public function effectivePartialCreditPercentage(): int
    {
        return (int) ($this->partial_credit_percentage
            ?? config('quality.scoring.partial_credit_percentage', 50));
    }

    public function freezePartialCreditPercentage(): void
    {
        if ($this->partial_credit_percentage !== null) {
            return;
        }

        $this->update([
            'partial_credit_percentage' => $this->effectivePartialCreditPercentage(),
        ]);
    }

    public function assertEditable(): void
    {
        if (! $this->status->isEditable()) {
            $formName = $this->relationLoaded('form') ? $this->getRelation('form')?->name : null;
            $suffix = $formName !== null ? " del formulario {$formName}" : '';

            throw new DomainException(
                "La versión {$this->version}{$suffix} no es editable en estado {$this->status->label()}.",
            );
        }
    }
}
