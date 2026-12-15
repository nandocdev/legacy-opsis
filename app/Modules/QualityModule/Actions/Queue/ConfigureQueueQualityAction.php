<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Queue;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Enums\SamplingMode;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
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
        SamplingMode $mode = SamplingMode::Acd,
    ): QueueConfiguration {
        if (! $strategy->isSupported()) {
            throw new InvalidArgumentException("La estrategia '{$strategy->label()}' aún no está disponible para configuración.");
        }

        $validFrom = $validity['valid_from'] ?? null;
        $validTo = $validity['valid_to'] ?? null;

        if ($validFrom !== null && $validTo !== null && $validTo < $validFrom) {
            throw new InvalidArgumentException('La fecha de vigencia final debe ser posterior o igual a la inicial.');
        }

        return DB::transaction(function () use ($queueId, $formVersionId, $isActive, $strategy, $validFrom, $validTo, $mode) {
            $queue = CallQueue::findOrFail($queueId);

            if (! $queue->is_quality_evaluable) {
                throw new InvalidArgumentException('La cola no está marcada como evaluable para calidad.');
            }

            if ($formVersionId !== null) {
                $formVersion = FormVersion::with('form')->findOrFail($formVersionId);

                if (! $formVersion->isPublished()) {
                    throw new InvalidArgumentException('Solo se puede asignar una versión publicada del formulario.');
                }
            } elseif ($isActive) {
                throw new InvalidArgumentException('Debe asignar una versión publicada del formulario para activar la cola.');
            }

            if ($isActive) {
                $today = now()->toDateString();
                $conflictingTarget = SamplingTarget::query()
                    ->where('queue_id', $queue->id)
                    ->where('is_active', true)
                    ->where('period_start', '<=', $today)
                    ->where('period_end', '>=', $today)
                    ->where('strategy', '!=', $strategy->value)
                    ->exists();

                if ($conflictingTarget) {
                    throw new InvalidArgumentException('Existe una meta de muestreo activa con una estrategia distinta para esta cola.');
                }
            }

            return QueueConfiguration::updateOrCreate(
                ['queue_id' => $queue->id],
                [
                    'form_version_id' => $formVersionId,
                    'sampling_strategy' => $strategy,
                    'sampling_mode' => $mode,
                    'is_active' => $isActive,
                    'valid_from' => $validFrom,
                    'valid_to' => $validTo,
                ],
            );
        });
    }
}
