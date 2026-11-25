<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Improvement\CreateImprovementPlanAction;
use App\Modules\QualityModule\DTOs\CreateImprovementPlanDTO;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CoachingSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\ImprovementPlan;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ImprovementPlanForm extends Component
{
    public ?int $employeeId = null;

    public int $ownerId = 0;

    public string $title = '';

    public string $problem = '';

    public string $objective = '';

    public string $indicator = '';

    public string $initialValue = '';

    public string $targetValue = '';

    public string $startDate = '';

    public string $dueDate = '';

    /** @var array<int, string> */
    public array $evaluationIds = [];

    /** @var array<int, string> */
    public array $sessionIds = [];

    /** @var array<int, array{description: string, owner_id: int|string|null, due_date: string, notes: string}> */
    public array $actions = [];

    public function mount(): void
    {
        Gate::authorize('create', ImprovementPlan::class);

        $this->ownerId = (int) auth()->id();
        $this->employeeId = request()->filled('employee') ? (int) request('employee') : null;
        $this->startDate = now()->toDateString();
        $this->dueDate = now()->addMonth()->toDateString();

        if (request()->filled('evaluation')) {
            $this->evaluationIds = [(string) request('evaluation')];
        }

        if (request()->filled('session')) {
            $this->sessionIds = [(string) request('session')];
        }

        $this->addAction();
    }

    public function updatedEmployeeId(): void
    {
        $this->evaluationIds = [];
        $this->sessionIds = [];
    }

    public function addAction(): void
    {
        $this->actions[] = [
            'description' => '',
            'owner_id' => $this->ownerId,
            'due_date' => '',
            'notes' => '',
        ];
    }

    public function removeAction(int $index): void
    {
        unset($this->actions[$index]);
        $this->actions = array_values($this->actions);
    }

    public function submit(CreateImprovementPlanAction $action): void
    {
        Gate::authorize('create', ImprovementPlan::class);

        $this->validate([
            'employeeId' => ['required', 'integer', 'exists:employees,id'],
            'ownerId' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'problem' => ['required', 'string', 'max:5000'],
            'objective' => ['required', 'string', 'max:5000'],
            'indicator' => ['required', 'string', 'max:255'],
            'initialValue' => ['nullable', 'string', 'max:100'],
            'targetValue' => ['nullable', 'string', 'max:100'],
            'startDate' => ['required', 'date'],
            'dueDate' => ['required', 'date', 'after_or_equal:startDate'],
            'evaluationIds' => ['array'],
            'sessionIds' => ['array'],
            'actions' => ['array', 'min:1'],
            'actions.*.description' => ['required', 'string', 'max:2000'],
            'actions.*.owner_id' => ['required', 'integer', 'exists:users,id'],
            'actions.*.due_date' => ['nullable', 'date'],
        ]);

        $plan = $action->execute(new CreateImprovementPlanDTO(
            employee_id: $this->employeeId,
            owner_id: $this->ownerId,
            created_by: (int) auth()->id(),
            title: $this->title,
            problem: $this->problem,
            objective: $this->objective,
            indicator: $this->indicator,
            initial_value: $this->initialValue ?: null,
            target_value: $this->targetValue ?: null,
            start_date: $this->startDate,
            due_date: $this->dueDate,
            evaluationIds: $this->evaluationIds,
            coachingSessionIds: $this->sessionIds,
            actions: collect($this->actions)->map(fn ($action) => [
                'description' => $action['description'],
                'owner_id' => (int) $action['owner_id'],
                'due_date' => $action['due_date'] !== '' ? $action['due_date'] : null,
                'notes' => $action['notes'] ?: null,
            ])->all(),
        ));

        session()->flash('message', 'Plan de mejora creado.');

        $this->redirectRoute('quality.coaching.plans.show', ['plan' => $plan->id], navigate: true);
    }

    public function render()
    {
        $evaluations = $this->employeeId
            ? Evaluation::where('employee_id', $this->employeeId)
                ->operational()
                ->where('status', EvaluationStatus::Completed->value)
                ->with('queue')
                ->latest('dteval')
                ->get()
            : collect();

        $sessions = $this->employeeId
            ? CoachingSession::where('employee_id', $this->employeeId)->latest()->get()
            : collect();

        return view('quality::livewire.coaching.plans.form', [
            'employees' => Employee::orderBy('first_name')->get(),
            'owners' => User::whereHas('roles', fn ($query) => $query->whereIn('name', [
                'supervisor', 'coordinator', 'quality-supervisor', 'quality-coordinator', 'quality-admin', 'admin',
            ]))->orderBy('name')->get(),
            'evaluations' => $evaluations,
            'sessions' => $sessions,
        ])->layout('layouts.app', ['title' => 'Nuevo Plan de Mejora']);
    }
}
