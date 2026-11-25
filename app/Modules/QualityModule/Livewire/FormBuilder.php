<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Forms\CreateFormVersionAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class FormBuilder extends Component
{
    public Form $record;

    public FormVersion $formVersion;

    public string $sectionName = '';

    public string $newSectionId = '';

    public string $newCriteriaVersionId = '';

    public ?string $editingCriterionId = null;

    public int $editWeight = 0;

    public int $editOrden = 1;

    public bool $editCommentsRequired = false;

    public bool $editEvidenceRequired = false;

    public bool $editAllowNoAplica = true;

    public bool $showCriterionModal = false;

    /** @var array<int, string> */
    public array $formRedFlagIds = [];

    public function mount(Form $form, ?string $version = null): void
    {
        Gate::authorize('update', $form);

        $this->record = $form;

        $selected = $version !== null
            ? $form->versions()->findOrFail($version)
            : $form->latestVersion()->first();

        if ($selected === null) {
            $selected = app(CreateFormVersionAction::class)->execute($form->id);
        }

        $this->formVersion = $selected;
        $this->formRedFlagIds = $selected->redFlags()->pluck('red_flag_criteria_id')->all();
    }

    public function saveRedFlags(): void
    {
        $this->assertEditable();

        $this->validate([
            'formRedFlagIds' => ['array'],
            'formRedFlagIds.*' => ['string', 'exists:quality_red_flag_criteria,id'],
        ]);

        $this->formVersion->redFlags()->delete();

        foreach (array_unique($this->formRedFlagIds) as $redFlagId) {
            $this->formVersion->redFlags()->create([
                'red_flag_criteria_id' => $redFlagId,
            ]);
        }

        session()->flash('message', 'Hallazgos aplicables actualizados.');
    }

    public function newVersion(CreateFormVersionAction $action): void
    {
        Gate::authorize('update', $this->record);

        $version = $action->execute($this->record->id, $this->formVersion->id);

        session()->flash('message', "Versión {$version->version} creada en borrador.");
        $this->redirectRoute('quality.forms.builder', [
            'form' => $this->record->id,
            'version' => $version->id,
        ], navigate: true);
    }

    public function addSection(): void
    {
        $this->assertEditable();
        $this->validate(['sectionName' => ['required', 'string', 'max:255']]);

        FormSection::create([
            'form_version_id' => $this->formVersion->id,
            'name' => $this->sectionName,
            'orden' => (int) $this->formVersion->sections()->max('orden') + 1,
        ]);

        $this->sectionName = '';
        session()->flash('message', 'Sección agregada.');
    }

    public function addCriterion(): void
    {
        $this->assertEditable();
        $this->validate([
            'newSectionId' => ['required', 'string', 'exists:quality_form_sections,id'],
            'newCriteriaVersionId' => ['required', 'string', 'exists:quality_criteria_versions,id'],
        ]);

        $section = FormSection::where('form_version_id', $this->formVersion->id)
            ->findOrFail($this->newSectionId);

        $criteriaVersion = CriteriaVersion::findOrFail($this->newCriteriaVersionId);

        $exists = FormCriterion::where('form_section_id', $section->id)
            ->where('criteria_version_id', $criteriaVersion->id)
            ->exists();

        if ($exists) {
            session()->flash('error', 'El criterio ya está en esta sección.');

            return;
        }

        FormCriterion::create([
            'form_section_id' => $section->id,
            'criteria_version_id' => $criteriaVersion->id,
            'orden' => (int) $section->criteria()->max('orden') + 1,
            'weight' => $criteriaVersion->puntaje,
            'comments_required' => false,
            'evidence_required' => false,
            'allow_no_aplica' => true,
        ]);

        $this->newCriteriaVersionId = '';
        session()->flash('message', 'Criterio agregado.');
    }

    public function editCriterion(string $criterionId): void
    {
        $criterion = $this->findCriterion($criterionId);

        $this->editingCriterionId = $criterion->id;
        $this->editWeight = $criterion->effectiveWeight();
        $this->editOrden = $criterion->orden;
        $this->editCommentsRequired = $criterion->comments_required;
        $this->editEvidenceRequired = $criterion->evidence_required;
        $this->editAllowNoAplica = $criterion->allow_no_aplica;
        $this->showCriterionModal = true;
    }

    public function saveCriterion(): void
    {
        $this->assertEditable();

        if ($this->editingCriterionId === null) {
            return;
        }

        $this->validate([
            'editWeight' => ['required', 'integer', 'min:1', 'max:100'],
            'editOrden' => ['required', 'integer', 'min:1'],
        ]);

        $criterion = $this->findCriterion($this->editingCriterionId);

        $criterion->update([
            'weight' => $this->editWeight,
            'orden' => $this->editOrden,
            'comments_required' => $this->editCommentsRequired,
            'evidence_required' => $this->editEvidenceRequired,
            'allow_no_aplica' => $this->editAllowNoAplica,
        ]);

        $this->showCriterionModal = false;
        $this->reset(['editingCriterionId', 'editWeight', 'editOrden']);
        session()->flash('message', 'Criterio actualizado.');
    }

    public function removeCriterion(string $criterionId): void
    {
        $this->assertEditable();

        $this->findCriterion($criterionId)->delete();

        session()->flash('message', 'Criterio removido de la sección.');
    }

    public function moveCriterion(string $criterionId, string $direction): void
    {
        $this->assertEditable();

        $criterion = $this->findCriterion($criterionId);
        $siblings = FormCriterion::where('form_section_id', $criterion->form_section_id)
            ->orderBy('orden')
            ->get();

        $index = $siblings->search(fn (FormCriterion $item) => $item->id === $criterion->id);
        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if (! isset($siblings[$targetIndex])) {
            return;
        }

        $target = $siblings[$targetIndex];
        $currentOrder = $criterion->orden;

        $criterion->update(['orden' => $target->orden]);
        $target->update(['orden' => $currentOrder]);
    }

    public function publish(PublishFormVersionAction $action): void
    {
        Gate::authorize('publish', $this->record);

        $version = $action->execute($this->formVersion, (int) auth()->id());

        $this->formVersion = $version->refresh();
        session()->flash('message', "Versión {$version->version} publicada. El formulario ya no es editable.");
    }

    public function render()
    {
        $sections = $this->formVersion
            ->sections()
            ->with(['criteria.criteriaVersion.criteria'])
            ->get();

        $availableCriteria = Criteria::with('currentVersion')
            ->get()
            ->filter(fn (Criteria $criteria) => $criteria->currentVersion !== null)
            ->values();

        $queueConfigurations = QueueConfiguration::with(['queue', 'formVersion'])
            ->where('form_version_id', $this->formVersion->id)
            ->get();

        return view('quality::livewire.forms.builder', [
            'sections' => $sections,
            'availableCriteria' => $availableCriteria,
            'queueConfigurations' => $queueConfigurations,
            'versions' => $this->record->versions()->orderByDesc('version')->get(),
            'totalClassifications' => $this->formVersion->classifications()->count(),
            'availableRedFlags' => RedFlagCriteria::where('is_active', true)->orderBy('criterio_text')->get(),
        ])->layout('layouts.app', ['title' => 'Editor de Formulario']);
    }

    private function assertEditable(): void
    {
        Gate::authorize('update', $this->record);
        $this->formVersion->assertEditable();
    }

    private function findCriterion(string $criterionId): FormCriterion
    {
        $sectionIds = $this->formVersion->sections()->pluck('id');

        return FormCriterion::whereIn('form_section_id', $sectionIds)->findOrFail($criterionId);
    }
}
