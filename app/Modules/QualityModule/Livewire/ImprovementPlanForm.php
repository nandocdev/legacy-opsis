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
use App\Modules\QualityModule\Services\QualityAccessService;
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
        $this->startDate = now()->toDateString();
        $this->dueDate = now()->addMonth()->toDateString();

        $employee = request()->filled('employee')
            ? $this->resolveEmployee((int) request('employee'))
            : null;

        if (request()->filled('evaluation')) {
            $evaluation = $this->resolveEvaluation((string) request('evaluation'), $employee);
            $employee = $this->resolveEmployee($evaluation->employee_id);
            $this->evaluationIds = [$evaluation->id];
        }

        if (request()->filled('session')) {
            $session = $this->resolveCoachingSession((string) request('session'), $employee);
            $employee = $this->resolveEmployee($session->employee_id);
            $this->sessionIds = [$session->id];
        }

        $this->employeeId = $employee?->id;

        $this->addAction();
    }

    public function updatedEmployeeId(): void
    {
        $this->evaluationIds = [];
        $this->sessionIds = [];

        if ($this->employeeId !== null) {
            $this->employeeId = $this->resolveEmployee($this->employeeId)->id;
        }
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

        $employee = $this->resolveEmployee($this->employeeId);
        Gate::authorize('create', [ImprovementPlan::class, $employee]);

        $evaluationIds = $this->resolveEvaluationIds($this->evaluationIds, $employee);
        $sessionIds = $this->resolveCoachingSessionIds($this->sessionIds, $employee);

        $plan = $action->execute(new CreateImprovementPlanDTO(
            employee_id: $employee->id,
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
            evaluationIds: $evaluationIds,
            coachingSessionIds: $sessionIds,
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

    private function access(): QualityAccessService
    {
        return app(QualityAccessService::class);
    }

    private function resolveEmployee(int|string|null $employeeId): Employee
    {
        $employee = $this->access()
            ->employeesVisibleTo(auth()->user())
            ->findOrFail($employeeId);

        Gate::authorize('create', [ImprovementPlan::class, $employee]);

        return $employee;
    }

    private function resolveEvaluation(string $evaluationId, ?Employee $employee = null): Evaluation
    {
        $evaluation = Evaluation::query()
            ->visibleTo(auth()->user())
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->findOrFail($evaluationId);

        if ($employee !== null && $evaluation->employee_id !== $employee->id) {
            abort(403, 'La evaluación no pertenece al empleado seleccionado.');
        }

        Gate::authorize('view', $evaluation);

        return $evaluation;
    }

    private function resolveCoachingSession(string $sessionId, ?Employee $employee = null): CoachingSession
    {
        $session = CoachingSession::findOrFail($sessionId);

        if ($employee !== null && $session->employee_id !== $employee->id) {
            abort(403, 'La sesión no pertenece al empleado seleccionado.');
        }

        Gate::authorize('view', $session);

        return $session;
    }

    /**
     * @param  array<int, string>  $evaluationIds
     * @return array<int, string>
     */
    private function resolveEvaluationIds(array $evaluationIds, Employee $employee): array
    {
        $evaluationIds = array_values(array_unique($evaluationIds));

        if ($evaluationIds === []) {
            return [];
        }

        $evaluations = Evaluation::query()
            ->visibleTo(auth()->user())
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->where('employee_id', $employee->id)
            ->whereIn('id', $evaluationIds)
            ->get();

        abort_if($evaluations->count() !== count($evaluationIds), 403, 'Una evaluación no está disponible para el usuario.');

        foreach ($evaluations as $evaluation) {
            Gate::authorize('view', $evaluation);
        }

        return $evaluations->pluck('id')->all();
    }

    /**
     * @param  array<int, string>  $sessionIds
     * @return array<int, string>
     */
    private function resolveCoachingSessionIds(array $sessionIds, Employee $employee): array
    {
        $sessionIds = array_values(array_unique($sessionIds));

        if ($sessionIds === []) {
            return [];
        }

        $sessions = CoachingSession::whereIn('id', $sessionIds)
            ->where('employee_id', $employee->id)
            ->get();

        abort_if($sessions->count() !== count($sessionIds), 403, 'Una sesión no está disponible para el usuario.');

        foreach ($sessions as $session) {
            Gate::authorize('view', $session);
        }

        return $sessions->pluck('id')->all();
    }

    public function render()
    {
        $evaluations = $this->employeeId
            ? Evaluation::query()
                ->visibleTo(auth()->user())
                ->where('employee_id', $this->employeeId)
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
            'employees' => $this->access()->employeesVisibleTo(auth()->user())->orderBy('first_name')->get(),
            'owners' => User::whereHas('roles', fn ($query) => $query->whereIn('name', [
                'supervisor', 'coordinator', 'quality-supervisor', 'quality-coordinator', 'quality-admin', 'admin',
            ]))->orderBy('name')->get(),
            'evaluations' => $evaluations,
            'sessions' => $sessions,
        ])->layout('layouts.app', ['title' => 'Nuevo Plan de Mejora']);
    }
}
