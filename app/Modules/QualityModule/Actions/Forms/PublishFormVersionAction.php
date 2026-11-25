<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Enums\FormStatus;
use App\Modules\QualityModule\Models\FormVersion;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PublishFormVersionAction
{
    public function execute(FormVersion $version, ?int $userId = null): FormVersion
    {
        return DB::transaction(function () use ($version, $userId) {
            $locked = FormVersion::with(['form', 'sections.criteria'])->lockForUpdate()->findOrFail($version->id);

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

            $locked->form->versions()
                ->where('id', '!=', $locked->id)
                ->where('status', FormStatus::Published)
                ->update(['status' => FormStatus::Obsolete->value]);

            $locked->update([
                'status' => FormStatus::Published,
                'published_at' => now(),
                'published_by' => $userId,
            ]);

            AuditLog::log($locked, 'published');

            return $locked->refresh()->load(['sections.criteria', 'classifications', 'redFlags']);
        });
    }
}
