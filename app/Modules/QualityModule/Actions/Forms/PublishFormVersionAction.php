<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\FormStatus;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PublishFormVersionAction
{
    public function __construct(
        private readonly ValidateFormClassificationsAction $classifications,
    ) {}

    public function execute(
        FormVersion $version,
        ?int $userId = null,
        bool $reassignQueueConfigurations = false,
    ): FormVersion {
        return DB::transaction(function () use ($version, $userId, $reassignQueueConfigurations) {
            $locked = FormVersion::with(['form', 'sections.criteria', 'classifications'])
                ->lockForUpdate()
                ->findOrFail($version->id);

            if (! $locked->status->isEditable()) {
                throw new DomainException(
                    "Solo se pueden publicar versiones en borrador o revisión. Estado actual: {$locked->status->label()}.",
                );
            }

            $criteria = $locked->sections->flatMap->criteria;

            if ($criteria->isEmpty()) {
                throw new InvalidArgumentException('Un formulario no puede publicarse sin criterios.');
            }

            if ($criteria->contains(fn ($criterion) => $criterion->effectiveWeight() <= 0)) {
                throw new InvalidArgumentException('Todos los criterios deben tener un peso mayor que cero.');
            }

            $duplicated = $criteria->groupBy('criteria_version_id')->contains(fn ($group) => $group->count() > 1);

            if ($duplicated) {
                throw new InvalidArgumentException('Un criterio no puede repetirse dentro de la misma versión del formulario.');
            }

            if ($locked->sections->contains(fn ($section) => $section->weight !== null
                && ($section->weight < 1 || $section->weight > 100))) {
                throw new InvalidArgumentException('Los pesos de sección deben estar entre 1 y 100.');
            }

            if ($locked->min_score !== null && ($locked->min_score < 0 || $locked->min_score > 100)) {
                throw new InvalidArgumentException('El puntaje mínimo debe estar entre 0 y 100.');
            }

            if ($locked->partial_credit_percentage !== null
                && ($locked->partial_credit_percentage < 0 || $locked->partial_credit_percentage > 100)) {
                throw new InvalidArgumentException('El crédito parcial debe estar entre 0 y 100.');
            }

            $locked->freezePartialCreditPercentage();

            if ($locked->effectivePartialCreditPercentage() < 0
                || $locked->effectivePartialCreditPercentage() > 100) {
                throw new InvalidArgumentException('El crédito parcial debe estar entre 0 y 100.');
            }

            $this->classifications->execute($locked);

            $locked->form->versions()
                ->where('id', '!=', $locked->id)
                ->where('status', FormStatus::Published)
                ->update(['status' => FormStatus::Obsolete->value]);

            $locked->update([
                'status' => FormStatus::Published,
                'published_at' => now(),
                'published_by' => $userId,
            ]);

            if ($reassignQueueConfigurations) {
                QueueConfiguration::whereHas(
                    'formVersion',
                    fn ($query) => $query->where('form_id', $locked->form_id),
                )
                    ->where('form_version_id', '!=', $locked->id)
                    ->get()
                    ->each(function (QueueConfiguration $configuration) use ($locked) {
                        $configuration->update(['form_version_id' => $locked->id]);
                        AuditLog::log($configuration, 'queue_form_version_reassigned');
                    });
            }

            AuditLog::log($locked, 'published');

            return $locked->refresh()->load(['sections.criteria', 'classifications', 'redFlags']);
        });
    }
}
