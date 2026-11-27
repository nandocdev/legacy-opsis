<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SaveFormSectionAction
{
    /**
     * @param  array{name: string, weight?: int|string|null, description?: string|null}  $data
     */
    public function execute(
        FormVersion $version,
        array $data,
        ?FormSection $section = null,
    ): FormSection {
        return DB::transaction(function () use ($version, $data, $section) {
            $locked = FormVersion::lockForUpdate()->findOrFail($version->id);

            $locked->assertEditable();

            $name = trim((string) $data['name']);
            $weight = $data['weight'] ?? null;
            $weight = $weight === '' || $weight === null ? null : (int) $weight;

            if ($name === '') {
                throw new InvalidArgumentException('La sección debe tener un nombre.');
            }

            if ($weight !== null && ($weight < 1 || $weight > 100)) {
                throw new InvalidArgumentException('El peso de la sección debe estar entre 1 y 100.');
            }

            if ($section !== null) {
                if ($section->form_version_id !== $locked->id) {
                    throw new InvalidArgumentException('La sección no pertenece a la versión del formulario.');
                }

                $section = FormSection::where('form_version_id', $locked->id)
                    ->findOrFail($section->id);

                $section->update([
                    'name' => $name,
                    'description' => $data['description'] ?? $section->description,
                    'weight' => $weight,
                ]);

                AuditLog::log($section, 'updated');

                return $section->refresh();
            }

            $section = FormSection::create([
                'form_version_id' => $locked->id,
                'name' => $name,
                'description' => $data['description'] ?? null,
                'orden' => (int) $locked->sections()->max('orden') + 1,
                'weight' => $weight,
            ]);

            AuditLog::log($section, 'created');

            return $section;
        });
    }
}
