<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Calibrations\CreateCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\FindCalibrationEligibleInteractionsAction;
use App\Modules\QualityModule\DTOs\CreateCalibrationSessionDTO;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationType;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\CalibrationOptionsService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class CalibrationCreate extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $queueFilter = null;

    public ?string $sourceEvaluationId = null;

    public string $title = '';

    public string $description = '';

    public string $objective = '';

    public string $type = 'internal';

    public string $scheduledAt = '';

    public int $scoreThreshold = 10;

    public int $facilitatorId = 0;

    /** @var array<int, array{user_id: int|string|null, role: string, notes: string}> */
    public array $participants = [];

    protected $queryString = [
        'search' => ['except' => ''],
        'queueFilter' => ['except' => null],
    ];

    public function mount(): void
    {
        Gate::authorize('create', CalibrationSession::class);

        $this->facilitatorId = (int) auth()->id();
        $this->scoreThreshold = (int) config('quality.calibration.score_threshold', 10);

        if (request()->filled('evaluacion')) {
            $this->selectInteraction((string) request('evaluacion'));
        }

        $this->addParticipant();
        $this->addParticipant();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingQueueFilter(): void
    {
        $this->resetPage();
    }

    public function selectInteraction(string $evaluationId): void
    {
        $evaluation = $this->resolveSourceEvaluation($evaluationId);

        $this->sourceEvaluationId = $evaluation->id;

        if ($this->title === '') {
            $this->title = 'Calibración '.($evaluation->employee?->full_name ?? 'de evaluación');
        }
    }

    public function addParticipant(): void
    {
        $this->participants[] = [
            'user_id' => null,
            'role' => CalibrationParticipantRole::Evaluator->value,
            'notes' => '',
        ];
    }

    public function removeParticipant(int $index): void
    {
        unset($this->participants[$index]);
        $this->participants = array_values($this->participants);
    }

    public function submit(CreateCalibrationSessionAction $action): void
    {
        Gate::authorize('create', CalibrationSession::class);

        $this->validate([
            'sourceEvaluationId' => ['required', 'string', 'exists:quality_evaluations,id'],
            'facilitatorId' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', 'string'],
            'scheduledAt' => ['nullable', 'date'],
            'scoreThreshold' => ['required', 'integer', 'min:0', 'max:100'],
            'participants' => ['array'],
            'participants.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'participants.*.role' => ['required', 'string'],
            'participants.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->resolveSourceEvaluation($this->sourceEvaluationId);

        $participants = collect($this->participants)
            ->filter(fn (array $participant) => ! empty($participant['user_id']))
            ->map(fn (array $participant) => [
                'user_id' => (int) $participant['user_id'],
                'role' => CalibrationParticipantRole::from($participant['role'])->value,
                'notes' => $participant['notes'] ?: null,
            ])
            ->values()
            ->all();

        $session = $action->execute(new CreateCalibrationSessionDTO(
            source_evaluation_id: $this->sourceEvaluationId,
            facilitator_id: $this->facilitatorId,
            created_by: (int) auth()->id(),
            title: $this->title,
            type: CalibrationType::from($this->type),
            description: $this->description ?: null,
            objective: $this->objective ?: null,
            scheduled_at: $this->scheduledAt !== '' ? $this->scheduledAt : null,
            score_threshold: $this->scoreThreshold,
            participants: $participants,
        ));

        session()->flash('message', 'Calibración creada.');

        $this->redirectRoute('quality.calibrations.show', ['session' => $session->id], navigate: true);
    }

    private function resolveSourceEvaluation(?string $evaluationId): Evaluation
    {
        $evaluation = Evaluation::query()
            ->visibleTo(auth()->user())
            ->operational()
            ->where('status', EvaluationStatus::Completed->value)
            ->with(['employee', 'queue', 'formVersion'])
            ->findOrFail($evaluationId);

        Gate::authorize('view', $evaluation);

        return $evaluation;
    }

    public function render(
        FindCalibrationEligibleInteractionsAction $eligible,
        CalibrationOptionsService $options,
    ) {
        $interactions = $eligible->execute(
            array_filter([
                'search' => $this->search,
                'queue_id' => $this->queueFilter,
            ], fn ($value) => $value !== null && $value !== ''),
            auth()->user(),
            10,
        );

        $selectedEvaluation = $this->sourceEvaluationId
            ? $this->resolveSourceEvaluation($this->sourceEvaluationId)->load(['employee.team', 'formVersion.form'])
            : null;

        return view('quality::livewire.calibrations.create', [
            'interactions' => $interactions,
            'selectedEvaluation' => $selectedEvaluation,
            'facilitators' => $options->facilitators(),
            'participantOptions' => $options->participants(),
            'queues' => $options->queues(),
            'types' => CalibrationType::cases(),
            'roles' => CalibrationParticipantRole::cases(),
        ])->layout('layouts.app', ['title' => 'Nueva Calibración']);
    }
}
