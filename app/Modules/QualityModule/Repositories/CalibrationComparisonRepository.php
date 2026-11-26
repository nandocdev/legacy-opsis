<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Repositories;

use App\Modules\QualityModule\Enums\CalibrationDiscrepancyType;
use App\Modules\QualityModule\Models\CalibrationDiscrepancy;
use App\Modules\QualityModule\Models\CalibrationSession;
use Illuminate\Support\Collection;

final class CalibrationComparisonRepository
{
    /**
     * @return Collection<int, CalibrationDiscrepancy>
     */
    public function discrepancies(
        CalibrationSession $session,
        ?CalibrationDiscrepancyType $type = null,
    ): Collection {
        return CalibrationDiscrepancy::query()
            ->with(['criteriaVersion.criteria', 'redFlagCriteria', 'participants.user'])
            ->where('calibration_session_id', $session->id)
            ->when($type !== null, fn ($query) => $query->where('type', $type->value))
            ->orderByRaw("CASE type WHEN 'red_flag_divergence' THEN 1 WHEN 'na_divergence' THEN 2 WHEN 'response_divergence' THEN 3 WHEN 'score_divergence' THEN 4 ELSE 5 END")
            ->orderBy('created_at')
            ->get();
    }
}
