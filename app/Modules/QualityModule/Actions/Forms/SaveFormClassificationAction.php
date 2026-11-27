<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SaveFormClassificationAction
{
    public function __construct(
        private readonly ValidateFormClassificationsAction $validator,
    ) {}

    /**
     * @param  array{label: string, min_score: int|string, max_score: int|string, color?: string|null}  $data
     */
    public function execute(
        FormVersion $version,
        array $data,
        ?FormClassification $classification = null,
    ): FormClassification {
        return DB::transaction(function () use ($version, $data, $classification) {
            $locked = FormVersion::lockForUpdate()->findOrFail($version->id);

            $locked->assertEditable();

            if ($classification !== null && $classification->form_version_id !== $locked->id) {
                throw new InvalidArgumentException('La clasificación no pertenece a la versión del formulario.');
            }

            $this->validator->execute($locked, $classification, $data);

            $payload = [
                'label' => trim((string) $data['label']),
                'min_score' => (int) $data['min_score'],
                'max_score' => (int) $data['max_score'],
                'color' => $data['color'] ?? null,
            ];

            if ($classification !== null) {
                $saved = FormClassification::where('form_version_id', $locked->id)
                    ->findOrFail($classification->id);

                $saved->update($payload);
                AuditLog::log($saved, 'updated');

                return $saved->refresh();
            }

            $saved = FormClassification::create([
                'form_version_id' => $locked->id,
                ...$payload,
            ]);

            AuditLog::log($saved, 'created');

            return $saved;
        });
    }
}
