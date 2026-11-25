<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Actions\Forms\BootstrapFormsFromQueueCriteriaAction;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\QueueCriteria;
use App\Modules\QualityModule\Models\RedFlagCriteria;

function seedLegacyQueueCriteria(CallQueue $queue, string $code, int $orden, int $puntaje = 10): void
{
    $criteria = Criteria::create(['code' => $code]);
    $version = CriteriaVersion::create([
        'criteria_id' => $criteria->id,
        'version' => 1,
        'criterio_text' => "Criterio {$code}",
        'puntaje' => $puntaje,
        'valid_from' => now()->toDateString(),
    ]);

    QueueCriteria::create([
        'queue_id' => $queue->id,
        'criteria_version_id' => $version->id,
        'orden' => $orden,
        'is_active' => true,
    ]);
}

it('genera formularios versionados desde queue_criteria de forma idempotente', function () {
    $centro = CallQueue::create([
        'name' => 'CSQ_CENTRO_CONTACTO',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);
    $farmacia = CallQueue::create([
        'name' => 'CSQ_FARMACIA',
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    seedLegacyQueueCriteria($centro, 'CM-TR_1', 1);
    seedLegacyQueueCriteria($centro, 'CM-TR_2', 2, 5);
    seedLegacyQueueCriteria($centro, 'WEB_1', 1);
    seedLegacyQueueCriteria($farmacia, 'FARM_1', 1);

    RedFlagCriteria::create([
        'criterio_text' => 'Falta grave',
        'perdida' => 10,
        'impact_type' => 'penalty',
        'impact_value' => 10,
        'is_active' => true,
    ]);

    $stats = app(BootstrapFormsFromQueueCriteriaAction::class)->execute();

    $cmTr = Form::where('code', 'QA-CM-TR')->firstOrFail();
    $web = Form::where('code', 'QA-WEB')->firstOrFail();
    $farm = Form::where('code', 'QA-FARM')->firstOrFail();

    expect($stats['forms_created'])->toBe(3)
        ->and($cmTr->publishedVersion)->not->toBeNull()
        ->and($web->publishedVersion)->toBeNull()
        ->and($farm->publishedVersion)->not->toBeNull()
        ->and($cmTr->publishedVersion->sections->first()->criteria)->toHaveCount(2)
        ->and($web->versions->first()->sections->first()->criteria)->toHaveCount(1)
        ->and($farm->publishedVersion->sections->first()->criteria)->toHaveCount(1)
        ->and($cmTr->publishedVersion->redFlags)->toHaveCount(1)
        ->and($cmTr->publishedVersion->classifications)->toHaveCount(4)
        ->and($cmTr->legacy_source)->toBe('quality_queue_criteria')
        ->and($cmTr->publishedVersion->source)->toBe('bootstrap');

    $centroConfiguration = QueueConfiguration::where('queue_id', $centro->id)->firstOrFail();
    $farmConfiguration = QueueConfiguration::where('queue_id', $farmacia->id)->firstOrFail();

    expect($centroConfiguration->form_version_id)->toBe($cmTr->publishedVersion->id)
        ->and($farmConfiguration->form_version_id)->toBe($farm->publishedVersion->id);

    $again = app(BootstrapFormsFromQueueCriteriaAction::class)->execute();

    expect($again['forms_created'])->toBe(0)
        ->and($again['versions_created'])->toBe(0)
        ->and(Form::whereIn('code', ['QA-CM-TR', 'QA-WEB', 'QA-FARM'])->count())->toBe(3)
        ->and(QueueConfiguration::where('queue_id', $centro->id)->count())->toBe(1);
});
