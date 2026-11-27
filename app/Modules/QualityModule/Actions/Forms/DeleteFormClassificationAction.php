<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class DeleteFormClassificationAction
{
    public function execute(FormVersion $version, FormClassification $classification): void
    {
        DB::transaction(function () use ($version, $classification) {
            $locked = FormVersion::lockForUpdate()->findOrFail($version->id);

            $locked->assertEditable();

            if ($classification->form_version_id !== $locked->id) {
                throw new InvalidArgumentException('La clasificación no pertenece a la versión del formulario.');
            }

            $classification = FormClassification::where('form_version_id', $locked->id)
                ->findOrFail($classification->id);

            $classification->delete();

            AuditLog::log($classification, 'deleted');
        });
    }
}
