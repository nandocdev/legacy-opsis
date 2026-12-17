<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\QualityModule\Actions\Coaching\CreateCoachingSessionAction;
use App\Modules\QualityModule\DTOs\CreateCoachingSessionDTO;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CoachingForm extends Component
{
    public ?string $evaluationId = null;

    public int $ownerId = 0;

    public string $scheduledAt = '';

    public string $followUpAt = '';

    public string $strengths = '';

    public string $opportunities = '';

    public string $supervisorNotes = '';

    public string $agreements = '';

    /** @var array<int, string> */
    public array $selectedScores = [];

    /** @var array<int, string> */
    public array $selectedRedFlags = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('quality.coaching.manage'), 403);

        $this->ownerId = (int) auth()->id();

        if (request()->filled('evaluation')) {
            $evaluation = $this->resolveEvaluation((string) request('evaluation'));
            $this->evaluationId = $evaluation->id;
        }
    }

    public function updatedEvaluationId(): void
    {
        $this->selectedScores = [];
        $this->selectedRedFlags = [];

        if ($this->evaluationId !== null && $this->evaluationId !== '') {
            $this->evaluationId = $this->resolveEvaluation($this->evaluationId)->id;
        }
    }

    public function submit(CreateCoachingSessionAction $action): void
    {
        $this->validate([
            'evaluationId' => ['required', 'string', 'exists:quality_evaluations,id'],
            'ownerId' => ['required', 'integer', 'exists:users,id'],
            'scheduledAt' => ['nullable', 'date'],
            'followUpAt' => ['nullable', 'date', 'after_or_equal:scheduledAt'],
            'strengths' => ['nullable', 'string', 'max:5000'],
            'opportunities' => ['nullable', 'string', 'max:5000'],
            'supervisorNotes' => ['nullable', 'string', 'max:5000'],
            'agreements' => ['nullable', 'string', 'max:5000'],
            'selectedScores' => ['array'],
            'selectedScores.*' => ['string'],
            'selectedRedFlags' => ['array'],
            'selectedRedFlags.*' => ['string'],
        ]);

        $evaluation = $this->resolveEvaluation($this->evaluationId);

        $session = $action->execute(new CreateCoachingSessionDTO(
            evaluation_id: $evaluation->id,
            owner_id: $this->ownerId,
            created_by: (int) auth()->id(),
            scheduled_at: $this->scheduledAt !== '' ? $this->scheduledAt : null,
            follow_up_at: $this->followUpAt !== '' ? $this->followUpAt : null,
            strengths: $this->strengths ?: null,
            opportunities: $this->opportunities ?: null,
            supervisor_notes: $this->supervisorNotes ?: null,
            agreements: $this->agreements ?: null,
            evaluationScoreIds: $this->selectedScores,
            redFlagIds: $this->selectedRedFlags,
        ));

        session()->flash('message', 'Sesión de coaching creada.');

        $this->redirectRoute('quality.coaching.show', ['session' => $session->id], navigate: true);
    }

    private function resolveEvaluation(?string $evaluationId): Evaluation
    {
        $evaluation = Evaluation::query()
            ->visibleTo(auth()->user())
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->with(['employee', 'scores.criteriaVersion.criteria', 'redFlags.redFlagCriteria'])
            ->findOrFail($evaluationId);

        Gate::authorize('create', [CoachingSession::class, $evaluation]);

        return $evaluation;
    }

    public function render()
    {
        $evaluations = Evaluation::query()
            ->visibleTo(auth()->user())
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->with(['employee.team', 'queue'])
            ->latest('dteval')
            ->limit(200)
            ->get();

        $selectedEvaluation = $this->evaluationId
            ? $this->resolveEvaluation($this->evaluationId)
            : null;

        return view('quality::livewire.coaching.form', [
            'evaluations' => $evaluations,
            'selectedEvaluation' => $selectedEvaluation,
            'owners' => User::whereHas('roles', fn ($query) => $query->whereIn('name', [
                'supervisor', 'coordinator', 'quality-supervisor', 'quality-coordinator', 'quality-admin', 'admin',
            ]))->orderBy('name')->get(),
        ])->layout('layouts.app', ['title' => 'Nuevo Coaching']);
    }
}
