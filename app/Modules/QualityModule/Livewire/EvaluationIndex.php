<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\Channel;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\DeleteEvaluationAction;
use App\Modules\QualityModule\Actions\Evaluations\FindAssignableEvaluatorsAction;
use App\Modules\QualityModule\Actions\Evaluations\FindRecoverableEvaluationsAction;
use App\Modules\QualityModule\Actions\Evaluations\ReassignEvaluationAction;
use App\Modules\QualityModule\Models\Evaluation;
use App\Shared\Contracts\Quality\EvaluationRepositoryInterface;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class EvaluationIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $queueFilter = null;

    public ?int $teamFilter = null;

    public ?int $employeeFilter = null;

    public ?int $evaluatorFilter = null;

    public ?string $channelFilter = null;

    public ?string $classificationFilter = null;

    public ?string $redFlagFilter = null;

    public ?string $scope = 'all';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?string $statusFilter = null;

    public string $sortField = 'dteval';

    public string $sortDirection = 'desc';

    public bool $showReassignModal = false;

    public ?string $reassignEvaluationId = null;

    public ?int $reassignToUserId = null;

    public string $reassignReason = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'queueFilter' => ['except' => null],
        'teamFilter' => ['except' => null],
        'employeeFilter' => ['except' => null],
        'evaluatorFilter' => ['except' => null],
        'channelFilter' => ['except' => null],
        'classificationFilter' => ['except' => null],
        'redFlagFilter' => ['except' => null],
        'scope' => ['except' => 'all'],
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
        'statusFilter' => ['except' => null],
    ];

    public function updating(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function voidEvaluation(string $evaluationId, DeleteEvaluationAction $action): void
    {
        $evaluation = Evaluation::findOrFail($evaluationId);
        Gate::authorize('delete', $evaluation);

        try {
            $action->execute($evaluationId);
            session()->flash('message', 'Evaluación anulada. La interacción quedó liberada para muestreo.');
        } catch (Throwable $exception) {
            session()->flash('error', $exception->getMessage());
        }
    }

    public function openReassign(string $evaluationId): void
    {
        $evaluation = Evaluation::findOrFail($evaluationId);
        Gate::authorize('assign', $evaluation);

        $this->reassignEvaluationId = $evaluation->id;
        $this->reassignToUserId = $evaluation->assigned_to;
        $this->reassignReason = '';
        $this->showReassignModal = true;
    }

    public function confirmReassign(ReassignEvaluationAction $action): void
    {
        $this->validate([
            'reassignEvaluationId' => ['required', 'string'],
            'reassignToUserId' => ['required', 'integer', 'exists:users,id'],
            'reassignReason' => ['nullable', 'string', 'max:255'],
        ]);

        $evaluation = Evaluation::findOrFail($this->reassignEvaluationId);
        Gate::authorize('assign', $evaluation);

        try {
            $action->execute(
                $evaluation,
                (int) $this->reassignToUserId,
                (int) auth()->id(),
                $this->reassignReason !== '' ? $this->reassignReason : null,
            );
            $this->showReassignModal = false;
            $this->reset(['reassignEvaluationId', 'reassignToUserId', 'reassignReason']);
            session()->flash('message', 'Evaluación reasignada correctamente.');
        } catch (Throwable $exception) {
            $this->addError('reassignToUserId', $exception->getMessage());
        }
    }

    public function render(
        EvaluationRepositoryInterface $repo,
        FindRecoverableEvaluationsAction $recoverable,
        FindAssignableEvaluatorsAction $assignableEvaluators,
    ) {
        $evaluations = $repo->paginated(
            filters: array_filter([
                'search' => $this->search,
                'fecha_desde' => $this->dateFrom,
                'fecha_hasta' => $this->dateTo,
                'queue_id' => $this->queueFilter,
                'team_id' => $this->teamFilter,
                'employee_id' => $this->employeeFilter,
                'evaluator_id' => $this->evaluatorFilter,
                'channel_id' => $this->channelFilter,
                'classification' => $this->classificationFilter,
                'has_redflag' => $this->redFlagFilter === null || $this->redFlagFilter === ''
                    ? null
                    : $this->redFlagFilter === '1',
                'status' => $this->statusFilter,
                'scope' => $this->scope,
            ], fn ($value) => $value !== null && $value !== ''),
            sortField: $this->sortField,
            sortDirection: $this->sortDirection,
            viewer: auth()->user(),
        );

        return view('quality::livewire.evaluation-index', [
            'evaluations' => $evaluations,
            'queues' => CallQueue::qualityEvaluable()->orderBy('name')->get(),
            'teams' => Team::orderBy('name')->get(),
            'evaluators' => User::whereIn('id', Evaluation::query()->operational()->select('evaluator_id')->distinct())
                ->orderBy('name')
                ->get(),
            'channels' => Channel::orderBy('name')->get(),
            'classifications' => Evaluation::query()
                ->operational()
                ->whereNotNull('classification')
                ->distinct()
                ->orderBy('classification')
                ->pluck('classification'),
            'recoverableCount' => $recoverable->execute(auth()->user())->count(),
            'assignableEvaluators' => $assignableEvaluators->execute(),
        ])->layout('layouts.app', ['title' => 'Evaluaciones de Calidad']);
    }
}
