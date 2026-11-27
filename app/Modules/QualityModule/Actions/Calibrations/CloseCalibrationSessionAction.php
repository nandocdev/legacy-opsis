<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Calibrations;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\DTOs\CloseCalibrationSessionDTO;
use App\Modules\QualityModule\Enums\CalibrationAgreementStatus;
use App\Modules\QualityModule\Enums\CalibrationOutcome;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationStance;
use App\Modules\QualityModule\Models\CalibrationAgreement;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationRecommendation;
use App\Modules\QualityModule\Models\CalibrationResult;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

final class CloseCalibrationSessionAction
{
    public function __construct(
        private readonly CheckCalibrationSessionSubmissionReadinessAction $readiness,
        private readonly BuildCalibrationResultAction $resultBuilder,
    ) {}

    public function execute(CalibrationSession $session, CloseCalibrationSessionDTO $dto): CalibrationResult
    {
        Gate::authorize('close', $session);

        return DB::transaction(function () use ($session, $dto) {
            $locked = CalibrationSession::lockForUpdate()->findOrFail($session->id);

            if ($locked->status === CalibrationSessionStatus::Completed) {
                $result = $locked->result()->first();

                if ($result === null) {
                    throw new InvalidArgumentException('La sesión está completada pero no tiene resultado congelado.');
                }

                return $result;
            }

            if ($locked->status !== CalibrationSessionStatus::Reviewing) {
                throw new InvalidArgumentException('Solo se puede cerrar una calibración en revisión.');
            }

            if ($locked->comparison_unlocked_at === null) {
                throw new InvalidArgumentException('La comparación debe estar habilitada antes del cierre.');
            }

            $readiness = $this->readiness->execute($locked);

            if (! $readiness['ready']) {
                throw new InvalidArgumentException('La calibración todavía no tiene todas las evaluaciones requeridas.');
            }

            $this->validateConsensus($dto);

            $discrepancies = $locked->discrepancies()
                ->with(['entries.author', 'participants.user', 'agreements.stances', 'resolver'])
                ->get();

            $agreements = $locked->agreements()
                ->with(['discrepancies', 'stances', 'criteriaVersion.criteria'])
                ->get();

            $recommendations = $locked->recommendations()
                ->with(['discrepancies', 'criteriaVersion.criteria'])
                ->get();

            $this->assertDiscrepanciesDocumented($discrepancies, $agreements, $recommendations);
            $this->assertAgreementsDocumented($agreements, $recommendations);

            $built = $this->resultBuilder->execute($locked, $dto);

            $result = CalibrationResult::create([
                'calibration_session_id' => $locked->id,
                'consensus_score' => $dto->consensusScore,
                'consensus_justification' => $dto->consensusJustification,
                'summary' => $built['summary'],
                'facilitator_observations' => $dto->facilitatorObservations,
                'conclusions' => $dto->conclusions,
                'snapshot' => $built,
                'generated_by' => auth()->id(),
                'generated_at' => now(),
                'frozen_at' => now(),
            ]);

            $locked->update([
                'status' => CalibrationSessionStatus::Completed,
                'completed_at' => now(),
                'closed_by' => auth()->id(),
                'closing_notes' => $dto->closingNotes ?? $locked->closing_notes,
            ]);

            AuditLog::log($locked, 'closed');
            AuditLog::log($result, 'created');

            return $result->refresh();
        });
    }

    private function validateConsensus(CloseCalibrationSessionDTO $dto): void
    {
        if ($dto->consensusScore !== null && ($dto->consensusScore < 0 || $dto->consensusScore > 100)) {
            throw new InvalidArgumentException('La puntuación consensuada debe estar entre 0 y 100.');
        }

        if ($dto->consensusScore !== null && trim((string) $dto->consensusJustification) === '') {
            throw new InvalidArgumentException('La puntuación consensuada requiere justificación.');
        }

        if ($dto->consensusScore === null && trim((string) $dto->consensusJustification) !== '') {
            throw new InvalidArgumentException('La justificación de consenso requiere una puntuación consensuada.');
        }
    }

    /**
     * @param  Collection<int, CalibrationDiscrepancy>  $discrepancies
     * @param  Collection<int, CalibrationAgreement>  $agreements
     * @param  Collection<int, CalibrationRecommendation>  $recommendations
     */
    private function assertDiscrepanciesDocumented($discrepancies, $agreements, $recommendations): void
    {
        foreach ($discrepancies as $discrepancy) {
            if (! $discrepancy->status->isFinal()) {
                throw new InvalidArgumentException("La discrepancia «{$discrepancy->title}» aún no tiene un desenlace final.");
            }

            if ($discrepancy->resolution_type === null
                || trim((string) $discrepancy->resolution) === ''
                || trim((string) $discrepancy->resolution_justification) === ''
                || $discrepancy->resolved_by === null
                || $discrepancy->resolved_at === null) {
                throw new InvalidArgumentException("La discrepancia «{$discrepancy->title}» no tiene resolución, justificación o responsable completo.");
            }

            if ($discrepancy->resolution_type === CalibrationOutcome::Consensus) {
                $agreement = $agreements->first(fn (CalibrationAgreement $agreement) => $agreement->outcome === CalibrationOutcome::Consensus
                    && $agreement->discrepancies->contains('id', $discrepancy->id));

                if ($agreement === null) {
                    throw new InvalidArgumentException("La discrepancia «{$discrepancy->title}» se resolvió por consenso pero no tiene acuerdo vinculado.");
                }

                $this->assertConsensusAgreement($agreement);
            }

            if ($discrepancy->resolution_type === CalibrationOutcome::FollowUpRequired) {
                $hasRecommendation = $recommendations->contains(fn (CalibrationRecommendation $recommendation) => $recommendation->discrepancies->contains('id', $discrepancy->id));

                if (! $hasRecommendation) {
                    throw new InvalidArgumentException("La discrepancia «{$discrepancy->title}» requiere una recomendación de seguimiento vinculada.");
                }
            }
        }
    }

    /**
     * @param  Collection<int, CalibrationAgreement>  $agreements
     * @param  Collection<int, CalibrationRecommendation>  $recommendations
     */
    private function assertAgreementsDocumented($agreements, $recommendations): void
    {
        foreach ($agreements as $agreement) {
            if ($agreement->status !== CalibrationAgreementStatus::Recorded) {
                throw new InvalidArgumentException('Solo los acuerdos vigentes pueden formar parte del cierre.');
            }

            if ($agreement->stances->isEmpty()) {
                throw new InvalidArgumentException('Cada acuerdo debe tener al menos una postura individual registrada.');
            }

            if ($agreement->outcome === CalibrationOutcome::Consensus) {
                $this->assertConsensusAgreement($agreement);
            }

            if ($agreement->outcome === CalibrationOutcome::NoConsensus) {
                $disagreement = $agreement->stances->first(fn ($stance) => $stance->stance === CalibrationStance::Disagrees);

                if ($disagreement === null || trim((string) $disagreement->justification) === '') {
                    throw new InvalidArgumentException('Un acuerdo sin consenso debe incluir al menos un desacuerdo justificado.');
                }
            }

            if ($agreement->outcome === CalibrationOutcome::FacilitatorDecision
                && trim((string) $agreement->justification) === '') {
                throw new InvalidArgumentException('La decisión del facilitador requiere justificación.');
            }

            if ($agreement->outcome === CalibrationOutcome::FollowUpRequired) {
                $linked = $recommendations->contains(function (CalibrationRecommendation $recommendation) use ($agreement) {
                    if ($agreement->discrepancies->isNotEmpty()) {
                        return $recommendation->discrepancies
                            ->pluck('id')
                            ->intersect($agreement->discrepancies->pluck('id'))
                            ->isNotEmpty();
                    }

                    return $agreement->criteria_version_id !== null
                        && $recommendation->criteria_version_id === $agreement->criteria_version_id;
                });

                if (! $linked) {
                    throw new InvalidArgumentException('Un acuerdo que requiere seguimiento debe tener una recomendación vinculada.');
                }
            }
        }
    }

    private function assertConsensusAgreement(CalibrationAgreement $agreement): void
    {
        $hasAcceptance = $agreement->stances->contains(fn ($stance) => $stance->stance === CalibrationStance::Accepts);
        $hasDisagreement = $agreement->stances->contains(fn ($stance) => $stance->stance === CalibrationStance::Disagrees);

        if (! $hasAcceptance || $hasDisagreement) {
            throw new InvalidArgumentException('Un acuerdo de consenso requiere al menos una aceptación y ningún desacuerdo.');
        }
    }
}
