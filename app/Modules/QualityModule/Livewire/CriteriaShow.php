<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Models\Criteria;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CriteriaShow extends Component
{
    public Criteria $criteria;

    public function mount(Criteria $criteria): void
    {
        Gate::authorize('view', $criteria);

        $this->criteria = $criteria;
    }

    public function render()
    {
        return view('quality::livewire.criteria-show', [
            'versions' => $this->criteria->versions()->orderByDesc('version')->get(),
            'assignments' => $this->criteria->versions()
                ->with(['queueCriteria.queue', 'queueCriteria.criteriaVersion'])
                ->get()
                ->flatMap->queueCriteria,
        ])->layout('layouts.app', ['title' => 'Detalle de Criterio']);
    }
}
