<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Models\FormVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateFormVersionScoringAction
{
    public function execute(
        FormVersion $version,
        ?int $minScore,
        ?int $partialCreditPercentage,
    ): FormVersion {
        return DB::transaction(function () use ($version, $minScore, $partialCreditPercentage) {
            $locked = FormVersion::lockForUpdate()->findOrFail($version->id);

            $locked->assertEditable();

            if ($minScore !== null && ($minScore < 0 || $minScore > 100)) {
                throw new InvalidArgumentException('El puntaje mínimo debe estar entre 0 y 100.');
            }

            if ($partialCreditPercentage !== null && ($partialCreditPercentage < 0 || $partialCreditPercentage > 100)) {
                throw new InvalidArgumentException('El crédito parcial debe estar entre 0 y 100.');
            }

            $locked->update([
                'min_score' => $minScore,
                'partial_credit_percentage' => $partialCreditPercentage,
            ]);

            AuditLog::log($locked, 'scoring_configuration_updated');

            return $locked->refresh();
        });
    }
}
