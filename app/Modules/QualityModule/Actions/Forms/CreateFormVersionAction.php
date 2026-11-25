<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\QualityModule\Enums\FormStatus;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormRedFlag;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateFormVersionAction
{
    /**
     * Crea una nueva versión en borrador. Si se indica una versión origen,
     * copia secciones, criterios, clasificaciones y hallazgos.
     *
     * @param  array{min_score?: int|null, partial_credit_percentage?: int|null, notes?: string|null}  $attributes
     */
    public function execute(string $formId, ?string $fromVersionId = null, array $attributes = []): FormVersion
    {
        return DB::transaction(function () use ($formId, $fromVersionId, $attributes) {
            $form = Form::findOrFail($formId);

            $nextVersion = (int) $form->versions()->max('version') + 1;

            $source = $fromVersionId ? FormVersion::with([
                'sections.criteria',
                'classifications',
                'redFlags',
            ])->findOrFail($fromVersionId) : null;

            if ($source !== null && $source->form_id !== $form->id) {
                throw new InvalidArgumentException('La versión origen pertenece a otro formulario.');
            }

            $version = FormVersion::create([
                'form_id' => $form->id,
                'version' => $nextVersion,
                'status' => FormStatus::Draft,
                'min_score' => $attributes['min_score'] ?? $source?->min_score,
                'partial_credit_percentage' => $attributes['partial_credit_percentage'] ?? $source?->partial_credit_percentage,
                'notes' => $attributes['notes'] ?? null,
                'source' => $source !== null ? 'clone' : 'manual',
                'source_reference' => $source?->id,
            ]);

            if ($source !== null) {
                $this->copyStructure($source, $version);
            }

            return $version->load(['sections.criteria', 'classifications', 'redFlags']);
        });
    }

    private function copyStructure(FormVersion $source, FormVersion $target): void
    {
        foreach ($source->sections as $section) {
            $newSection = FormSection::create([
                'form_version_id' => $target->id,
                'name' => $section->name,
                'description' => $section->description,
                'orden' => $section->orden,
                'weight' => $section->weight,
            ]);

            foreach ($section->criteria as $criterion) {
                FormCriterion::create([
                    'form_section_id' => $newSection->id,
                    'criteria_version_id' => $criterion->criteria_version_id,
                    'orden' => $criterion->orden,
                    'weight' => $criterion->weight,
                    'comments_required' => $criterion->comments_required,
                    'evidence_required' => $criterion->evidence_required,
                    'allow_no_aplica' => $criterion->allow_no_aplica,
                ]);
            }
        }

        foreach ($source->classifications as $classification) {
            FormClassification::create([
                'form_version_id' => $target->id,
                'label' => $classification->label,
                'min_score' => $classification->min_score,
                'max_score' => $classification->max_score,
                'color' => $classification->color,
            ]);
        }

        foreach ($source->redFlags as $redFlag) {
            FormRedFlag::create([
                'form_version_id' => $target->id,
                'red_flag_criteria_id' => $red_flag->red_flag_criteria_id,
            ]);
        }
    }
}
