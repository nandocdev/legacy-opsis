<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Actions\CsvCriteriaImporter;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\QueueCriteria;
use Illuminate\Support\Facades\File;

it('no muta versiones historicas al reimportar criterios con cambios', function () {
    CallQueue::create([
        'name' => 'CSQ_INFORMACION_GENERAL',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $directory = storage_path('framework/testing/qa-import-'.uniqid());
    File::makeDirectory($directory, 0755, true);
    $path = $directory.'/_au_eval24_25__202601010000.csv';

    File::put($path, "id,criterio,puntaje,descripción\n1,Criterio original,10,Descripción original\n");

    $importer = app(CsvCriteriaImporter::class);
    $importer->execute($directory);

    $criteria = Criteria::where('code', 'AU_1')->firstOrFail();
    $firstVersion = $criteria->versions()->firstOrFail();
    $assignment = QueueCriteria::where('criteria_version_id', $firstVersion->id)->firstOrFail();

    File::put($path, "id,criterio,puntaje,descripción\n1,Criterio modificado,5,Descripción nueva\n");

    $importer->execute($directory);

    $versions = CriteriaVersion::where('criteria_id', $criteria->id)->orderBy('version')->get();
    $assignment->refresh();

    expect($versions)->toHaveCount(2)
        ->and($versions[0]->criterio_text)->toBe('Criterio original')
        ->and($versions[0]->puntaje)->toBe(10)
        ->and($versions[0]->valid_to)->not->toBeNull()
        ->and($versions[1]->criterio_text)->toBe('Criterio modificado')
        ->and($versions[1]->puntaje)->toBe(5)
        ->and($assignment->criteria_version_id)->toBe($versions[1]->id)
        ->and(QueueCriteria::where('criteria_version_id', $versions[0]->id)->count())->toBe(0);

    File::deleteDirectory($directory);
});
