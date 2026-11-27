<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Calibrations\BuildCalibrationResultAction;
use App\Modules\QualityModule\Actions\Calibrations\CloseCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationAgreementAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationAgreementStanceAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationDiscussionEntryAction;
use App\Modules\QualityModule\Actions\Calibrations\RecordCalibrationRecommendationAction;
use App\Modules\QualityModule\Actions\Calibrations\ResolveCalibrationDiscrepancyAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationDiscrepancyDiscussionAction;
use App\Modules\QualityModule\Actions\Calibrations\UpdateCalibrationRecommendationAction;
use App\Modules\QualityModule\DTOs\CloseCalibrationSessionDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationAgreementDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationAgreementStanceDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationDiscussionEntryDTO;
use App\Modules\QualityModule\DTOs\RecordCalibrationRecommendationDTO;
use App\Modules\QualityModule\DTOs\ResolveCalibrationDiscrepancyDTO;
use App\Modules\QualityModule\DTOs\UpdateCalibrationRecommendationDTO;
use App\Modules\QualityModule\Enums\CalibrationDiscussionEntryType;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationRecommendationPriority;
use App\Modules\QualityModule\Enums\CalibrationRecommendationStatus;
use App\Modules\QualityModule\Enums\CalibrationRecommendationType;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationStance;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Models\CalibrationAgreement;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationRecommendation;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Repositories\CalibrationReviewRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CalibrationReview extends Component
{
    public CalibrationSession $session;

    /** @var array<string, string> */
    public array $discussionBodies = [];

    /** @var array<string, string> */
    public array $discussionTypes = [];

    /** @var array<string, string> */
    public array $discussionParticipantIds = [];

    /** @var array<string, string> */
    public array $resolutionTypes = [];

    /** @var array<string, string> */
    public array $resolutionSummaries = [];

    /** @var array<string, string> */
    public array $resolutionJustifications = [];

    public string $agreementCriteriaVersionId = '';

    public string $agreementFormSectionId = '';

    public string $agreementOutcome = 'consensus';

    public string $agreementInterpretation = '';

    public string $agreementAgreedAnswer = '';

    public string $agreementJustification = '';

    public string $agreementEvidence = '';

    public string $agreementObservations = '';

    /** @var array<int, string> */
    public array $agreementDiscrepancyIds = [];

    public string $stanceAgreementId = '';

    public string $stanceParticipantId = '';

    public string $stance = 'accepts';

    public string $stanceJustification = '';

    public string $recommendationType = 'criterion_clarification';

    public string $recommendationTitle = '';

    public string $recommendationDescription = '';

    public string $recommendationReason = '';

    public string $recommendationCriteriaVersionId = '';

    public string $recommendationPriority = 'medium';

    public string $recommendationStatus = 'open';

    public ?int $recommendationFollowUpUserId = null;

    public string $recommendationFollowUpAt = '';

    public string $recommendationObservations = '';

    /** @var array<int, string> */
    public array $recommendationDiscrepancyIds = [];

    public string $updateRecommendationId = '';

    public string $updateRecommendationStatus = 'open';

    public string $updateRecommendationPriority = 'medium';

    public ?int $updateRecommendationFollowUpUserId = null;

    public string $updateRecommendationFollowUpAt = '';

    public string $updateRecommendationObservations = '';

    public string $closingNotes = '';

    public ?int $consensusScore = null;

    public string $consensusJustification = '';

    public string $summary = '';

    public string $conclusions = '';

    public string $facilitatorObservations = '';

    private CalibrationReviewRepository $repository;

    public function boot(CalibrationReviewRepository $repository): void
    {
        $this->repository = $repository;
    }

    public function mount(CalibrationSession $session): void
    {
        Gate::authorize('view', $session);

        $this->session = $this->repository->loadSession($session);
        $this->syncFormDefaults();
    }

    public function hydrate(): void
    {
        $this->session = $this->repository->loadSession($this->session);
        $this->syncFormDefaults();
    }

    public function startDiscussion(string $discrepancyId, StartCalibrationDiscrepancyDiscussionAction $action): void
    {
        $discrepancy = $this->findDiscrepancy($discrepancyId);

        try {
            $action->execute($this->session, $discrepancy);
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Discusión iniciada.');
    }

    public function addEntry(string $discrepancyId, RecordCalibrationDiscussionEntryAction $action): void
    {
        $this->validate([
            "discussionBodies.{$discrepancyId}" => ['required', 'string', 'max:5000'],
            "discussionTypes.{$discrepancyId}" => ['required', Rule::enum(CalibrationDiscussionEntryType::class)],
            "discussionParticipantIds.{$discrepancyId}" => ['nullable', 'string', 'exists:quality_calibration_participants,id'],
        ]);

        $entryType = CalibrationDiscussionEntryType::from($this->discussionTypes[$discrepancyId]);
        $participantId = $this->discussionParticipantIds[$discrepancyId] ?? null;

        try {
            $action->execute(
                $this->session,
                $this->findDiscrepancy($discrepancyId),
                new RecordCalibrationDiscussionEntryDTO(
                    entryType: $entryType,
                    body: $this->discussionBodies[$discrepancyId],
                    participantId: $participantId ?: null,
                ),
            );
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        unset($this->discussionBodies[$discrepancyId], $this->discussionParticipantIds[$discrepancyId]);
        $this->refreshSession();
        session()->flash('message', 'Intervención registrada.');
    }

    public function resolveDiscrepancy(string $discrepancyId, ResolveCalibrationDiscrepancyAction $action): void
    {
        $this->validate([
            "resolutionTypes.{$discrepancyId}" => ['required', Rule::enum(CalibrationOutcome::class)],
            "resolutionSummaries.{$discrepancyId}" => ['required', 'string', 'max:5000'],
            "resolutionJustifications.{$discrepancyId}" => ['required', 'string', 'max:5000'],
        ]);

        try {
            $action->execute(
                $this->session,
                $this->findDiscrepancy($discrepancyId),
                new ResolveCalibrationDiscrepancyDTO(
                    outcome: CalibrationOutcome::from($this->resolutionTypes[$discrepancyId]),
                    resolution: $this->resolutionSummaries[$discrepancyId],
                    justification: $this->resolutionJustifications[$discrepancyId],
                ),
            );
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Discrepancia resuelta.');
    }

    public function recordAgreement(RecordCalibrationAgreementAction $action): void
    {
        $this->validate([
            'agreementOutcome' => ['required', Rule::enum(CalibrationOutcome::class)],
            'agreementCriteriaVersionId' => ['nullable', 'string', Rule::exists('quality_criteria_versions', 'id')],
            'agreementFormSectionId' => ['nullable', 'string', Rule::exists('quality_form_sections', 'id')],
            'agreementInterpretation' => ['required', 'string', 'max:5000'],
            'agreementAgreedAnswer' => ['nullable', Rule::enum(EvaluationAnswer::class)],
            'agreementJustification' => ['required', 'string', 'max:5000'],
            'agreementEvidence' => ['nullable', 'string', 'max:5000'],
            'agreementObservations' => ['nullable', 'string', 'max:5000'],
            'agreementDiscrepancyIds' => ['array'],
            'agreementDiscrepancyIds.*' => ['string', 'exists:quality_calibration_discrepancies,id'],
        ]);

        try {
            $action->execute($this->session, new RecordCalibrationAgreementDTO(
                outcome: CalibrationOutcome::from($this->agreementOutcome),
                interpretation: $this->agreementInterpretation,
                justification: $this->agreementJustification,
                criteriaVersionId: $this->agreementCriteriaVersionId ?: null,
                formSectionId: $this->agreementFormSectionId ?: null,
                agreedAnswer: $this->agreementAgreedAnswer !== '' ? EvaluationAnswer::from($this->agreementAgreedAnswer) : null,
                evidence: $this->agreementEvidence ?: null,
                observations: $this->agreementObservations ?: null,
                discrepancyIds: $this->agreementDiscrepancyIds,
            ));
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->reset([
            'agreementCriteriaVersionId',
            'agreementFormSectionId',
            'agreementInterpretation',
            'agreementAgreedAnswer',
            'agreementJustification',
            'agreementEvidence',
            'agreementObservations',
            'agreementDiscrepancyIds',
        ]);
        $this->refreshSession();
        session()->flash('message', 'Acuerdo registrado.');
    }

    public function recordSelectedStance(RecordCalibrationAgreementStanceAction $action): void
    {
        if ($this->stanceAgreementId === '') {
            $this->addError('review', 'Seleccione un acuerdo para registrar la postura.');

            return;
        }

        $this->recordStance($this->stanceAgreementId, $action);
    }

    public function recordStance(string $agreementId, RecordCalibrationAgreementStanceAction $action): void
    {
        $this->validate([
            'stanceParticipantId' => ['required', 'string', 'exists:quality_calibration_participants,id'],
            'stance' => ['required', Rule::enum(CalibrationStance::class)],
            'stanceJustification' => ['nullable', 'string', 'max:5000'],
        ]);

        $agreement = CalibrationAgreement::where('calibration_session_id', $this->session->id)->findOrFail($agreementId);

        try {
            $action->execute($this->session, $agreement, new RecordCalibrationAgreementStanceDTO(
                participantId: $this->stanceParticipantId,
                stance: CalibrationStance::from($this->stance),
                justification: $this->stanceJustification ?: null,
            ));
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->reset(['stanceAgreementId', 'stanceParticipantId', 'stance', 'stanceJustification']);
        $this->refreshSession();
        session()->flash('message', 'Postura registrada.');
    }

    public function recordRecommendation(RecordCalibrationRecommendationAction $action): void
    {
        $this->validate([
            'recommendationType' => ['required', Rule::enum(CalibrationRecommendationType::class)],
            'recommendationTitle' => ['required', 'string', 'max:200'],
            'recommendationDescription' => ['required', 'string', 'max:5000'],
            'recommendationReason' => ['nullable', 'string', 'max:5000'],
            'recommendationCriteriaVersionId' => ['nullable', 'string', Rule::exists('quality_criteria_versions', 'id')],
            'recommendationPriority' => ['required', Rule::enum(CalibrationRecommendationPriority::class)],
            'recommendationStatus' => ['required', Rule::enum(CalibrationRecommendationStatus::class)],
            'recommendationFollowUpUserId' => ['nullable', 'integer', 'exists:users,id'],
            'recommendationFollowUpAt' => ['nullable', 'date'],
            'recommendationObservations' => ['nullable', 'string', 'max:5000'],
            'recommendationDiscrepancyIds' => ['array'],
            'recommendationDiscrepancyIds.*' => ['string', 'exists:quality_calibration_discrepancies,id'],
        ]);

        try {
            $action->execute($this->session, new RecordCalibrationRecommendationDTO(
                type: CalibrationRecommendationType::from($this->recommendationType),
                title: $this->recommendationTitle,
                description: $this->recommendationDescription,
                priority: CalibrationRecommendationPriority::from($this->recommendationPriority),
                status: CalibrationRecommendationStatus::from($this->recommendationStatus),
                reason: $this->recommendationReason ?: null,
                criteriaVersionId: $this->recommendationCriteriaVersionId ?: null,
                followUpUserId: $this->recommendationFollowUpUserId,
                followUpAt: $this->recommendationFollowUpAt ?: null,
                observations: $this->recommendationObservations ?: null,
                discrepancyIds: $this->recommendationDiscrepancyIds,
            ));
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->reset([
            'recommendationTitle',
            'recommendationDescription',
            'recommendationReason',
            'recommendationCriteriaVersionId',
            'recommendationFollowUpUserId',
            'recommendationFollowUpAt',
            'recommendationObservations',
            'recommendationStatus',
            'recommendationDiscrepancyIds',
        ]);
        $this->refreshSession();
        session()->flash('message', 'Recomendación registrada.');
    }

    public function editRecommendation(string $recommendationId): void
    {
        $recommendation = $this->session->recommendations->firstWhere('id', $recommendationId)
            ?? CalibrationRecommendation::where('calibration_session_id', $this->session->id)->findOrFail($recommendationId);

        $this->updateRecommendationId = $recommendation->id;
        $this->updateRecommendationStatus = $recommendation->status->value;
        $this->updateRecommendationPriority = $recommendation->priority->value;
        $this->updateRecommendationFollowUpUserId = $recommendation->follow_up_user_id;
        $this->updateRecommendationFollowUpAt = $recommendation->follow_up_at?->format('Y-m-d\TH:i') ?? '';
        $this->updateRecommendationObservations = $recommendation->observations ?? '';
    }

    public function updateRecommendation(UpdateCalibrationRecommendationAction $action): void
    {
        $this->validate([
            'updateRecommendationId' => ['required', 'string', 'exists:quality_calibration_recommendations,id'],
            'updateRecommendationStatus' => ['required', Rule::enum(CalibrationRecommendationStatus::class)],
            'updateRecommendationPriority' => ['required', Rule::enum(CalibrationRecommendationPriority::class)],
            'updateRecommendationFollowUpUserId' => ['nullable', 'integer', 'exists:users,id'],
            'updateRecommendationFollowUpAt' => ['nullable', 'date'],
            'updateRecommendationObservations' => ['nullable', 'string', 'max:5000'],
        ]);

        $recommendation = CalibrationRecommendation::where('calibration_session_id', $this->session->id)
            ->findOrFail($this->updateRecommendationId);

        try {
            $action->execute($this->session, $recommendation, new UpdateCalibrationRecommendationDTO(
                status: CalibrationRecommendationStatus::from($this->updateRecommendationStatus),
                priority: CalibrationRecommendationPriority::from($this->updateRecommendationPriority),
                followUpUserId: $this->updateRecommendationFollowUpUserId,
                followUpAt: $this->updateRecommendationFollowUpAt ?: null,
                observations: $this->updateRecommendationObservations ?: null,
            ));
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->reset([
            'updateRecommendationId',
            'updateRecommendationFollowUpUserId',
            'updateRecommendationFollowUpAt',
            'updateRecommendationObservations',
        ]);
        $this->refreshSession();
        session()->flash('message', 'Seguimiento de recomendación actualizado.');
    }

    public function closeSession(CloseCalibrationSessionAction $action): void
    {
        $this->validate([
            'closingNotes' => ['nullable', 'string', 'max:5000'],
            'consensusScore' => ['nullable', 'integer', 'min:0', 'max:100'],
            'consensusJustification' => ['nullable', 'string', 'max:5000', 'required_with:consensusScore'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'conclusions' => ['nullable', 'string', 'max:5000'],
            'facilitatorObservations' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $action->execute($this->session, new CloseCalibrationSessionDTO(
                closingNotes: $this->closingNotes ?: null,
                consensusScore: $this->consensusScore,
                consensusJustification: $this->consensusJustification ?: null,
                summary: $this->summary ?: null,
                conclusions: $this->conclusions ?: null,
                facilitatorObservations: $this->facilitatorObservations ?: null,
            ));
        } catch (\Throwable $exception) {
            $this->addError('review', $exception->getMessage());

            return;
        }

        $this->refreshSession();
        session()->flash('message', 'Calibración cerrada y resultado congelado.');
    }

    public function render(BuildCalibrationResultAction $resultBuilder)
    {
        $session = $this->session;
        $counts = $this->repository->counts($session);
        $criteriaOptions = $this->repository->criteriaOptions($session);
        $sectionOptions = $this->repository->sectionOptions($session);
        $criterionSectionMap = $this->repository->criterionSectionMap($session);
        $participants = $session->participants
            ->filter(fn (CalibrationParticipant $participant) => $participant->role->canEvaluate()
                && $participant->status->value !== 'withdrawn')
            ->values();

        $preview = null;
        $previewError = null;
        $result = null;

        $canViewResult = Gate::allows('viewResult', $session);
        $canClose = Gate::allows('close', $session);

        if ($session->status === CalibrationSessionStatus::Reviewing && $canClose) {
            try {
                $preview = $resultBuilder->execute($session, new CloseCalibrationSessionDTO(
                    consensusScore: $this->consensusScore,
                    consensusJustification: $this->consensusJustification ?: null,
                    summary: $this->summary ?: null,
                    conclusions: $this->conclusions ?: null,
                    facilitatorObservations: $this->facilitatorObservations ?: null,
                ));
            } catch (\Throwable $exception) {
                $previewError = $exception->getMessage();
            }
        }

        if ($session->status === CalibrationSessionStatus::Completed && $canViewResult) {
            $result = $session->result;
        }

        return view('quality::livewire.calibrations.review', [
            'counts' => $counts,
            'criteriaOptions' => $criteriaOptions,
            'sectionOptions' => $sectionOptions,
            'criterionSectionMap' => $criterionSectionMap,
            'participants' => $participants,
            'canDiscuss' => Gate::allows('discuss', $session),
            'canResolve' => Gate::allows('resolve', $session),
            'canManageAgreements' => Gate::allows('manageAgreements', $session),
            'canManageRecommendations' => Gate::allows('manageRecommendations', $session),
            'canClose' => $canClose,
            'canViewResult' => $canViewResult,
            'preview' => $preview,
            'previewError' => $previewError,
            'result' => $result,
            'myParticipantId' => $session->participants->firstWhere('user_id', auth()->id())?->id,
            'entryTypes' => [
                CalibrationDiscussionEntryType::Comment,
                CalibrationDiscussionEntryType::Position,
                CalibrationDiscussionEntryType::Evidence,
            ],
            'outcomes' => CalibrationOutcome::cases(),
            'stances' => CalibrationStance::cases(),
            'recommendationTypes' => CalibrationRecommendationType::cases(),
            'recommendationPriorities' => CalibrationRecommendationPriority::cases(),
            'recommendationStatuses' => CalibrationRecommendationStatus::cases(),
            'answers' => EvaluationAnswer::cases(),
            'roles' => CalibrationParticipantRole::cases(),
        ])->layout('layouts.app', ['title' => 'Revisión de Calibración']);
    }

    private function findDiscrepancy(string $id): CalibrationDiscrepancy
    {
        return $this->session->discrepancies->firstWhere('id', $id)
            ?? CalibrationDiscrepancy::where('calibration_session_id', $this->session->id)->findOrFail($id);
    }

    private function refreshSession(): void
    {
        $this->session = $this->repository->loadSession($this->session->fresh());
        $this->syncFormDefaults();
        $this->dispatch('calibration-session-updated');
    }

    private function syncFormDefaults(): void
    {
        foreach ($this->session->discrepancies as $discrepancy) {
            $this->discussionTypes[$discrepancy->id] ??= CalibrationDiscussionEntryType::Comment->value;
            $this->resolutionTypes[$discrepancy->id] ??= CalibrationOutcome::Consensus->value;
            $this->discussionParticipantIds[$discrepancy->id] ??= (string) ($this->session->participants->firstWhere('user_id', auth()->id())?->id ?? '');
        }

        $this->stanceParticipantId = $this->stanceParticipantId ?: (string) ($this->session->participants->firstWhere('user_id', auth()->id())?->id ?? '');
        $this->stanceAgreementId = $this->stanceAgreementId ?: (string) ($this->session->agreements->first()?->id ?? '');
    }
}
