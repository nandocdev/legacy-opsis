<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Queue;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ConfigureQueueQualityAction
{
    /**
     * @param  array{valid_from?: string|null, valid_to?: string|null}  $validity
     */
    public function execute(
        int $queueId,
        ?string $formVersionId,
        bool $isActive = true,
        SamplingStrategy $strategy = SamplingStrategy::Manual,
        array $validity = [],
    ): QueueConfiguration {
        return DB::transaction(function () use ($queueId, $formVersionId, $isActive, $strategy, $validity) {
            $queue = CallQueue::findOrFail($queueId);

            if (! $queue->is_quality_evaluable) {
                throw new InvalidArgumentException('La cola no está marcada como evaluable para calidad.');
            }

            if ($formVersionId !== null) {
                $formVersion = FormVersion::with('form')->findOrFail($formVersionId);

                if (! $formVersion->isPublished()) {
                    throw new InvalidArgumentException('Solo se puede asignar una versión publicada del formulario.');
                }
            }

            return QueueConfiguration::updateOrCreate(
                ['queue_id' => $queue->id],
                [
                    'form_version_id' => $formVersionId,
                    'sampling_strategy' => $strategy,
                    'is_active' => $isActive,
                    'valid_from' => $validity['valid_from'] ?? null,
                    'valid_to' => $validity['valid_to'] ?? null,
                ],
            );
        });
    }
}
