<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Repositories;

use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Collection;

final class CalibrationReviewRepository
{
    public function loadSession(CalibrationSession $session): CalibrationSession
    {
        return $session->load([
            'employee.team',
            'queue',
            'formVersion.form',
            'formVersion.sections.criteria.criteriaVersion.criteria',
            'facilitator',
            'participants.user',
            'participants.evaluation',
            'discrepancies.criteriaVersion.criteria',
            'discrepancies.redFlagCriteria',
            'discrepancies.participants.user',
            'discrepancies.entries.author',
            'discrepancies.entries.participant.user',
            'discrepancies.agreements',
            'discrepancies.resolver',
            'agreements.criteriaVersion.criteria',
            'agreements.formSection',
            'agreements.recorder',
            'agreements.discrepancies',
            'agreements.stances.participant.user',
            'agreements.stances.recorder',
            'recommendations.criteriaVersion.criteria',
            'recommendations.followUpUser',
            'recommendations.recorder',
            'recommendations.discrepancies',
            'result',
        ]);
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    public function criteriaOptions(CalibrationSession $session): Collection
    {
        return $session->formVersion?->sections
            ?->flatMap(fn ($section) => $section->criteria)
            ->map(fn ($criterion) => [
                'value' => $criterion->criteria_version_id,
                'label' => $criterion->criteriaVersion?->criteria?->code
                    ? $criterion->criteriaVersion->criteria->code.' · '.$criterion->criteriaVersion->criterio_text
                    : ($criterion->criteriaVersion?->criterio_text ?? 'Criterio'),
            ])
            ->unique('value')
            ->values() ?? collect();
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    public function sectionOptions(CalibrationSession $session): Collection
    {
        return $session->formVersion?->sections
            ?->map(fn ($section) => ['value' => $section->id, 'label' => $section->name])
            ->values() ?? collect();
    }

    /**
     * @return array<string, string>
     */
    public function criterionSectionMap(CalibrationSession $session): array
    {
        return $session->formVersion?->sections
            ?->flatMap(fn ($section) => $section->criteria->mapWithKeys(
                fn ($criterion) => [$criterion->criteria_version_id => $section->name],
            ))
            ->all() ?? [];
    }

    /**
     * @return array<string, int>
     */
    public function counts(CalibrationSession $session): array
    {
        return [
            'discrepancies' => $session->discrepancies->count(),
            'open_discrepancies' => $session->discrepancies
                ->filter(fn ($discrepancy) => ! $discrepancy->status->isFinal())
                ->count(),
            'final_discrepancies' => $session->discrepancies
                ->filter(fn ($discrepancy) => $discrepancy->status->isFinal())
                ->count(),
            'resolved_discrepancies' => $session->discrepancies
                ->filter(fn ($discrepancy) => $discrepancy->status->value === 'resolved')
                ->count(),
            'unresolved_discrepancies' => $session->discrepancies
                ->filter(fn ($discrepancy) => $discrepancy->status->value === 'unresolved')
                ->count(),
            'agreements' => $session->agreements->count(),
            'recommendations' => $session->recommendations->count(),
        ];
    }
}
