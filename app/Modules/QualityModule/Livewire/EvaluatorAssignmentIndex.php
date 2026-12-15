<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Assignments\AssignEvaluatorToTeamAction;
use App\Modules\QualityModule\Actions\Evaluations\FindAssignableEvaluatorsAction;
use App\Modules\QualityModule\Enums\AssignmentStatus;
use App\Modules\QualityModule\Models\EvaluatorAssignment;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithPagination;

class EvaluatorAssignmentIndex extends Component
{
    use WithPagination;

    public ?int $teamFilter = null;

    public ?int $evaluatorFilter = null;

    public ?int $formEvaluatorId = null;

    public ?int $formTeamId = null;

    public string $formPeriodStart = '';

    public string $formPeriodEnd = '';

    public ?int $formTarget = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', EvaluatorAssignment::class);

        $this->formPeriodStart = now()->startOfMonth()->toDateString();
        $this->formPeriodEnd = now()->endOfMonth()->toDateString();
    }

    public function save(AssignEvaluatorToTeamAction $action): void
    {
        Gate::authorize('create', EvaluatorAssignment::class);

        $this->errorMessage = null;

        $this->validate([
            'formEvaluatorId' => ['required', 'integer', 'exists:users,id'],
            'formTeamId' => ['required', 'integer', 'exists:teams,id'],
            'formPeriodStart' => ['required', 'date'],
            'formPeriodEnd' => ['required', 'date', 'after_or_equal:formPeriodStart'],
            'formTarget' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $action->execute(
                $this->formEvaluatorId,
                $this->formTeamId,
                $this->formPeriodStart,
                $this->formPeriodEnd,
                $this->formTarget,
                (int) auth()->id(),
            );
        } catch (InvalidArgumentException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->reset(['formEvaluatorId', 'formTeamId', 'formTarget']);
        session()->flash('message', 'Asignación guardada.');
    }

    public function close(string $assignmentId): void
    {
        $assignment = EvaluatorAssignment::findOrFail($assignmentId);
        Gate::authorize('update', $assignment);

        $assignment->update(['status' => AssignmentStatus::Completed->value]);
        session()->flash('message', 'Asignación cerrada.');
    }

    public function render(FindAssignableEvaluatorsAction $evaluators)
    {
        Gate::authorize('viewAny', EvaluatorAssignment::class);

        $assignments = EvaluatorAssignment::with(['evaluator', 'team', 'assigner'])
            ->when($this->teamFilter !== null, fn ($query) => $query->where('team_id', $this->teamFilter))
            ->when($this->evaluatorFilter !== null, fn ($query) => $query->where('evaluator_user_id', $this->evaluatorFilter))
            ->orderByDesc('period_start')
            ->paginate(25);

        return view('quality::livewire.evaluator-assignment-index', [
            'assignments' => $assignments,
            'teams' => Team::active()->orderBy('name')->get(),
            'evaluators' => $evaluators->execute(),
        ])->layout('layouts.app', ['title' => 'Asignación de Evaluadores']);
    }
}
