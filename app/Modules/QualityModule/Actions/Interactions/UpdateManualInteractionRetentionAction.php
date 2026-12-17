<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Models\ManualInteraction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UpdateManualInteractionRetentionAction
{
    private const CLASSIFICATIONS = ['internal', 'confidential', 'pii'];

    /**
     * @param  array{data_classification?: string|null, retention_until?: string|null, consent_reference?: string|null}  $attributes
     */
    public function execute(ManualInteraction $manual, array $attributes): ManualInteraction
    {
        if (isset($attributes['data_classification']) && ! in_array($attributes['data_classification'], self::CLASSIFICATIONS, true)) {
            throw new InvalidArgumentException('Clasificación de datos inválida.');
        }

        return DB::transaction(function () use ($manual, $attributes) {
            $manual->update(array_filter([
                'data_classification' => $attributes['data_classification'] ?? null,
                'retention_until' => $attributes['retention_until'] ?? null,
                'consent_reference' => $attributes['consent_reference'] ?? null,
            ], fn ($value) => $value !== null));

            AuditLog::log($manual, 'updated');

            return $manual->fresh();
        });
    }
}
