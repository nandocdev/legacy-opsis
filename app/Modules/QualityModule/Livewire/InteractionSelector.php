<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleCallRecordsAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class InteractionSelector extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $queueFilter = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'queueFilter' => ['except' => null],
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
    ];

    public function updating(): void
    {
        $this->resetPage();
    }

    public function start(int $callRecordId, StartEvaluationAction $action): void
    {
        Gate::authorize('create', Evaluation::class);

        $evaluation = $action->execute($callRecordId, (int) auth()->id());

        $this->redirectRoute('quality.evaluations.show', [
            'evaluation' => $evaluation->id,
        ], navigate: true);
    }

    public function render(FindEligibleCallRecordsAction $action)
    {
        $calls = $action->execute(filters: array_filter([
            'search' => $this->search,
            'queue_id' => $this->queueFilter,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ], fn ($value) => $value !== null && $value !== ''));

        return view('quality::livewire.interaction-selector', [
            'calls' => $calls,
            'queues' => CallQueue::qualityEvaluable()->orderBy('name')->get(),
        ])->layout('layouts.app', ['title' => 'Seleccionar Interacción']);
    }
}
