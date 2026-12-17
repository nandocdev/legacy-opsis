<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Interactions\CreateManualInteractionAction;
use App\Modules\QualityModule\Actions\Interactions\FindEligibleInteractionsAction;
use App\Modules\QualityModule\Actions\Interactions\FindEvaluatorActiveEvaluationsAction;
use App\Modules\QualityModule\Actions\Interactions\StartEvaluationAction;
use App\Modules\QualityModule\Actions\Interactions\StartManualEvaluationAction;
use App\Modules\QualityModule\Actions\Queue\FindEvaluableQueuesAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Actions\Sampling\ExecuteRandomSamplingAction;
use App\Modules\QualityModule\Actions\Sampling\ResolveSamplingStrategyAction;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Exceptions\EvaluationAlreadyExistsException;
use App\Modules\QualityModule\Models\Evaluation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class InteractionSelector extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $mode = 'acd';

    public $clip = null;

    public ?int $manualQueueId = null;

    public ?int $manualAgentId = null;

    public ?string $manualCallStartedAt = null;

    public ?int $manualCallRecordId = null;

    public string $clipClassification = 'internal';

    public ?string $clipRetentionUntil = null;

    public ?string $clipConsentReference = null;

    public string $search = '';

    public ?int $queueFilter = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?int $randomCount = null;

    public ?string $errorMessage = null;

    public ?string $statusMessage = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'queueFilter' => ['except' => null],
        'dateFrom' => ['except' => null],
        'dateTo' => ['except' => null],
    ];

    public function updating(): void
    {
        $this->resetPage();
        $this->errorMessage = null;
        $this->statusMessage = null;
    }

    public function selectMode(string $mode): void
    {
        $this->mode = in_array($mode, ['acd', 'clip_acd', 'clip_manual'], true) ? $mode : 'acd';
        $this->errorMessage = null;
        $this->statusMessage = null;
        $this->resetPage();
    }

    public function startManualClip(CreateManualInteractionAction $createManual, StartManualEvaluationAction $startManual): void
    {
        Gate::authorize('create', Evaluation::class);

        $this->errorMessage = null;
        $this->statusMessage = null;

        $this->validate([
            'clip' => ['required', 'file', 'max:204800', 'mimes:mp4,webm,mov,mp3,wav'],
            'manualQueueId' => ['required', 'integer', 'exists:call_queues,id'],
            'manualCallStartedAt' => [$this->mode === 'clip_manual' ? 'required' : 'nullable', 'date'],
            'manualAgentId' => [$this->mode === 'clip_manual' ? 'required' : 'nullable', 'integer'],
            'clipClassification' => ['required', 'string', 'in:internal,confidential,pii'],
            'clipRetentionUntil' => ['nullable', 'date', 'after:today'],
            'clipConsentReference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $interaction = $createManual->execute(
                $this->clip,
                auth()->user(),
                $this->mode === 'clip_acd' ? $this->manualCallRecordId : null,
                [
                    'queue_id' => $this->manualQueueId,
                    'agent_employee_id' => $this->manualAgentId,
                    'call_started_at' => $this->manualCallStartedAt,
                    'call_duration_seconds' => 0,
                ],
                null,
                null,
                null,
                [
                    'data_classification' => $this->clipClassification,
                    'retention_until' => $this->clipRetentionUntil,
                    'consent_reference' => $this->clipConsentReference,
                ],
            );

            $evaluation = $startManual->execute($interaction, (int) auth()->id());
        } catch (InvalidArgumentException|AuthorizationException|EvaluationAlreadyExistsException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->redirectRoute('quality.evaluations.show', ['evaluation' => $evaluation->id], navigate: true);
    }

    public function start(int $callRecordId, StartEvaluationAction $action): void
    {
        Gate::authorize('create', Evaluation::class);

        $this->errorMessage = null;
        $this->statusMessage = null;

        try {
            $result = $action->reserve($callRecordId, (int) auth()->id(), SamplingStrategy::Manual);
        } catch (InvalidArgumentException|AuthorizationException|EvaluationAlreadyExistsException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->redirectRoute('quality.evaluations.show', [
            'evaluation' => $result->evaluation->id,
        ], navigate: true);
    }

    public function executeRandom(ExecuteRandomSamplingAction $action): void
    {
        Gate::authorize('create', Evaluation::class);

        $this->errorMessage = null;
        $this->statusMessage = null;

        if ($this->queueFilter === null) {
            $this->errorMessage = 'Seleccione una cola para ejecutar el muestreo aleatorio.';

            return;
        }

        try {
            $result = $action->execute(
                queueId: $this->queueFilter,
                evaluatorId: (int) auth()->id(),
                count: $this->randomCount,
            );
        } catch (InvalidArgumentException|AuthorizationException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $started = $result['evaluations'];

        if ($started->isEmpty()) {
            if ($result['conflict_count'] > 0) {
                $this->errorMessage = "No se pudieron iniciar evaluaciones: {$result['conflict_count']} interacciones fueron tomadas concurrentemente por otro evaluador.";

                return;
            }

            $this->statusMessage = 'No se iniciaron evaluaciones: no hay interacciones elegibles disponibles o la meta ya está cubierta.';

            return;
        }

        if ($result['is_partial']) {
            $this->statusMessage = "Operación parcial: se iniciaron {$result['started_count']} de {$result['requested_count']} evaluaciones"
                .($result['conflict_count'] > 0 ? " ({$result['conflict_count']} conflictos de concurrencia)." : '.');

            return;
        }

        if ($started->count() === 1) {
            $this->redirectRoute('quality.evaluations.show', [
                'evaluation' => $started->first()->id,
            ], navigate: true);

            return;
        }

        $this->statusMessage = "Se iniciaron {$started->count()} evaluaciones mediante muestreo aleatorio.";
    }

    public function render(
        FindEligibleInteractionsAction $action,
        FindEvaluatorActiveEvaluationsAction $activeEvaluationsAction,
        FindEvaluableQueuesAction $evaluableQueuesAction,
        ResolveSamplingStrategyAction $resolveStrategy,
        CalculateSamplingComplianceAction $complianceAction,
    ) {
        $calls = $action->execute(filters: array_filter([
            'search' => $this->search,
            'queue_id' => $this->queueFilter,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ], fn ($value) => $value !== null && $value !== ''), viewerId: auth()->id());

        $resolution = $this->queueFilter !== null
            ? $resolveStrategy->execute($this->queueFilter)
            : null;

        $compliance = $resolution !== null
            ? $complianceAction->execute(
                $this->queueFilter,
                $resolution->periodStart,
                $resolution->periodEnd,
                auth()->id(),
            )
            : null;

        $myActiveEvaluations = $activeEvaluationsAction->execute((int) auth()->id(), $this->queueFilter);

        return view('quality::livewire.interaction-selector', [
            'calls' => $calls,
            'queues' => $evaluableQueuesAction->execute(),
            'resolution' => $resolution,
            'compliance' => $compliance,
            'myActiveEvaluations' => $myActiveEvaluations,
        ])->layout('layouts.app', ['title' => 'Seleccionar Interacción']);
    }
}
