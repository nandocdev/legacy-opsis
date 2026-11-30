<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Actions\Intelligence\AnalyzeQualityTrendsAction;
use App\Modules\QualityModule\Actions\Intelligence\BuildAnalyticalBaseQueryAction;
use App\Modules\QualityModule\DTOs\Intelligence\AnalyticalContextDTO;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormVersion;

function f53HistFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F53-HA', 'name' => 'Unidad Hist A', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F53-HB', 'name' => 'Unidad Hist B', 'type' => 'unit',
    ]));

    // Sin equipo operativo: la atribución bajo prueba es solo organizacional.
    $emp = Employee::factory()->create(['team_id' => null, 'is_active' => true]);

    $assign = fn (int $unitId, string $from) => app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
        new AssignEmployeeToOrganizationalUnitDTO(employeeId: $emp->id, organizationalUnitId: $unitId, validFrom: $from)
    );
    $assign($unitA->id, '2026-01-01');
    $assign($unitB->id, '2026-06-01');

    $queue = CallQueue::create(['name' => 'CSQ F53 '.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);
    $form = Form::create(['code' => 'QA-F53-'.uniqid(), 'name' => 'Form F53', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'published_at' => now(), 'source' => 'test']);
    $evaluator = User::factory()->create(['is_active' => true]);

    $makeEval = fn (string $dteval, int $score) => Evaluation::create([
        'queue_id' => $queue->id,
        'form_version_id' => $version->id,
        'employee_id' => $emp->id,
        'evaluator_id' => $evaluator->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => $dteval,
        'score_final' => $score,
        'status' => EvaluationStatus::Completed,
    ]);

    // Creadas hoy (created_at = ahora), fechadas en su período de negocio.
    $e0 = $makeEval('2026-01-01', 90); // == valid_from de A
    $e1 = $makeEval('2026-03-15', 80); // vigente en A
    $e2 = $makeEval('2026-06-01', 70); // == valid_until de A y valid_from de B → B
    $e3 = $makeEval('2026-07-10', 60); // vigente en B
    $e4 = $makeEval('2025-12-01', 50); // sin adscripción válida
    $e5 = $makeEval('2025-12-31', 55); // sin adscripción válida (víspera de A)

    $scopedB = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedB->id, 'organizational_unit_id' => $unitB->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    $scopedA = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedA->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    $global = User::factory()->create(['is_active' => true]);
    $global->assignRole('admin');

    return compact('unitA', 'unitB', 'emp', 'e0', 'e1', 'e2', 'e3', 'e4', 'e5', 'scopedA', 'scopedB', 'global');
}

function f53HistContext(?int $unitId = null): AnalyticalContextDTO
{
    return new AnalyticalContextDTO(
        periodStart: '2026-01-01',
        periodEnd: '2026-12-31',
        baselineStart: '2025-01-01',
        baselineEnd: '2025-12-31',
        minSampleSize: 1,
        unitId: $unitId,
    );
}

it('F53-A/B: la evaluación de un transferido se atribuye a la unidad vigente en su dteval', function () {
    $f = f53HistFixture();
    $action = app(BuildAnalyticalBaseQueryAction::class);

    $idsA = $action->execute(f53HistContext($f['unitA']->id), '2026-01-01', '2026-12-31')->pluck('id')->all();
    $idsB = $action->execute(f53HistContext($f['unitB']->id), '2026-01-01', '2026-12-31')->pluck('id')->all();

    expect($idsA)->toContain($f['e0']->id, $f['e1']->id)
        ->and($idsA)->not->toContain($f['e2']->id, $f['e3']->id, $f['e4']->id)
        ->and($idsB)->toContain($f['e2']->id, $f['e3']->id)
        ->and($idsB)->not->toContain($f['e0']->id, $f['e1']->id, $f['e4']->id);
});

it('F53-C: el límite respeta [valid_from, valid_until)', function () {
    $f = f53HistFixture();
    $action = app(BuildAnalyticalBaseQueryAction::class);

    // e2 cae exactamente en valid_from de B y valid_until de A → solo B.
    $idsA = $action->execute(f53HistContext($f['unitA']->id), '2026-06-01', '2026-06-01')->pluck('id')->all();
    $idsB = $action->execute(f53HistContext($f['unitB']->id), '2026-06-01', '2026-06-01')->pluck('id')->all();

    expect($idsA)->not->toContain($f['e2']->id)
        ->and($idsB)->toContain($f['e2']->id);
});

it('F53-D: el evento sin adscripción válida no se atribuye a la unidad actual', function () {
    $f = f53HistFixture();
    $action = app(BuildAnalyticalBaseQueryAction::class);

    $idsA = $action->execute(f53HistContext($f['unitA']->id), '2025-01-01', '2025-12-31')->pluck('id')->all();
    $idsB = $action->execute(f53HistContext($f['unitB']->id), '2025-01-01', '2025-12-31')->pluck('id')->all();
    $idsAll = $action->execute(f53HistContext(), '2025-01-01', '2025-12-31')->pluck('id')->all();

    expect($idsA)->toBeEmpty()
        ->and($idsB)->toBeEmpty()
        ->and($idsAll)->toContain($f['e4']->id, $f['e5']->id);
});

it('F53-E: base, tendencias por unidad y dashboard coinciden en la atribución', function () {
    $f = f53HistFixture();

    $trends = app(AnalyzeQualityTrendsAction::class)->execute(f53HistContext());
    $byUnit = $trends['by_unit']->keyBy(fn ($dto) => $dto->entityId ?? 'none');

    expect($byUnit['none']->currentSampleSize)->toBe(0)
        ->and($byUnit[$f['unitA']->id]->currentSampleSize)->toBe(2)
        ->and($byUnit[$f['unitA']->id]->currentAverage)->toBe(85.0)
        ->and($byUnit[$f['unitB']->id]->currentSampleSize)->toBe(2)
        ->and($byUnit[$f['unitB']->id]->currentAverage)->toBe(65.0)
        ->and($byUnit['none']->baselineSampleSize)->toBe(2);

    $dashboard = app(BuildQualityDashboardAction::class)->execute([
        'date_from' => '2026-01-01', 'date_to' => '2026-12-31',
    ]);
    $dist = collect($dashboard['unit_distribution'])->keyBy('unit_id');

    expect($dashboard['completed'])->toBe(4)
        ->and($dist->keys()->map(fn ($key) => $key === '' ? null : (int) $key)->all())->toContain($f['unitA']->id, $f['unitB']->id)
        ->and($dist[$f['unitA']->id]['total'])->toBe(2)
        ->and($dist[$f['unitB']->id]['total'])->toBe(2)
        ->and($dist->keys()->all())->toHaveCount(2);

    $dashboardA = app(BuildQualityDashboardAction::class)->execute([
        'date_from' => '2026-01-01', 'date_to' => '2026-12-31',
        'organizational_unit_id' => $f['unitA']->id,
    ]);

    expect($dashboardA['completed'])->toBe(2);
});

it('F53-F: la corrección histórica no amplía los scopes', function () {
    $f = f53HistFixture();
    $action = app(BuildAnalyticalBaseQueryAction::class);

    // El empleado está hoy en B: el usuario con scope solo en A no ve nada.
    $scopedAIds = $action->execute(f53HistContext($f['unitA']->id), '2026-01-01', '2026-12-31', $f['scopedA'])->pluck('id')->all();
    expect($scopedAIds)->toBeEmpty();

    // El usuario con scope en B ve el historial completo del empleado y el
    // filtro histórico lo acota a la unidad del evento.
    $scopedBAll = $action->execute(f53HistContext(), '2026-01-01', '2026-12-31', $f['scopedB'])->pluck('id')->all();
    $scopedBInA = $action->execute(f53HistContext($f['unitA']->id), '2026-01-01', '2026-12-31', $f['scopedB'])->pluck('id')->all();

    expect($scopedBAll)->toHaveCount(4)
        ->and($scopedBInA)->toContain($f['e0']->id, $f['e1']->id)
        ->and($scopedBInA)->not->toContain($f['e2']->id, $f['e3']->id);

    // Acceso global explícito conserva el comportamiento autorizado.
    $globalIds = $action->execute(f53HistContext(), '2026-01-01', '2026-12-31', $f['global'])->pluck('id')->all();
    expect($globalIds)->toHaveCount(4);
});
