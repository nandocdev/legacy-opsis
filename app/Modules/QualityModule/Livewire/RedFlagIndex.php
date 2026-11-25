<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class RedFlagIndex extends Component
{
    public string $search = '';

    public bool $showModal = false;

    public ?string $editingId = null;

    public string $text = '';

    public int $penalty = 0;

    public string $impactType = 'penalty';

    public int $impactValue = 0;

    public bool $isActive = true;

    public function openCreate(): void
    {
        Gate::authorize('create', RedFlagCriteria::class);

        $this->reset(['editingId', 'text', 'penalty', 'impactType', 'impactValue', 'isActive']);
        $this->impactType = FindingImpact::Penalty->value;
        $this->showModal = true;
    }

    public function openEdit(string $id): void
    {
        $redFlag = RedFlagCriteria::findOrFail($id);

        Gate::authorize('update', $redFlag);

        $this->editingId = $redFlag->id;
        $this->text = $redFlag->criterio_text;
        $this->penalty = $redFlag->perdida;
        $this->impactType = $redFlag->impact_type->value;
        $this->impactValue = $redFlag->impact_value ?? $redFlag->perdida;
        $this->isActive = $redFlag->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'text' => ['required', 'string', 'max:255'],
            'impactType' => ['required', Rule::enum(FindingImpact::class)],
            'impactValue' => ['required', 'integer', 'min:0', 'max:100'],
            'penalty' => ['required', 'integer', 'min:0', 'max:100'],
            'isActive' => ['boolean'],
        ]);

        $attributes = [
            'criterio_text' => $this->text,
            'perdida' => $this->penalty,
            'impact_type' => $this->impactType,
            'impact_value' => $this->impactValue,
            'is_active' => $this->isActive,
        ];

        if ($this->editingId !== null) {
            $redFlag = RedFlagCriteria::findOrFail($this->editingId);
            Gate::authorize('update', $redFlag);
            $redFlag->update($attributes);
        } else {
            Gate::authorize('create', RedFlagCriteria::class);
            RedFlagCriteria::create($attributes);
        }

        $this->showModal = false;
        session()->flash('message', 'Hallazgo crítico guardado.');
    }

    public function toggle(string $id): void
    {
        $redFlag = RedFlagCriteria::findOrFail($id);

        Gate::authorize('update', $redFlag);

        $redFlag->update(['is_active' => ! $redFlag->is_active]);
    }

    public function render()
    {
        $redFlags = RedFlagCriteria::query()
            ->when($this->search !== '', fn ($query) => $query->where('criterio_text', 'ilike', "%{$this->search}%"))
            ->orderBy('criterio_text')
            ->get();

        return view('quality::livewire.red-flag-index', [
            'redFlags' => $redFlags,
            'impacts' => FindingImpact::cases(),
        ])->layout('layouts.app', ['title' => 'Hallazgos Críticos de Calidad']);
    }
}
