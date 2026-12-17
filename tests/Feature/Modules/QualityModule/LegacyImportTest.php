<?php

declare(strict_types=1);

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Import\ImportLegacyDatasetAction;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Feedback;

function legacyImporter(): ImportLegacyDatasetAction
{
    return new ImportLegacyDatasetAction(app(PublishFormVersionAction::class));
}

function legacyFixturePath(): string
{
    return base_path('tests/Fixtures/qa_legacy');
}

it('importa formularios, personas, evaluaciones y calibración legacy', function () {
    $stats = legacyImporter()->execute(legacyFixturePath());

    expect($stats['forms'])->toBe(1)
        ->and($stats['versions'])->toBe(2)
        ->and($stats['criteria'])->toBe(5)
        ->and($stats['red_flags'])->toBe(2)
        ->and($stats['employees'])->toBe(3)
        ->and($stats['users'])->toBeGreaterThanOrEqual(2)
        ->and($stats['evaluations'])->toBe(2)
        ->and($stats['feedbacks'])->toBe(1)
        ->and($stats['sessions'])->toBe(1);

    // Integridad: suma de puntajes == score en cada evaluación operativa.
    $evaluations = Evaluation::with('scores', 'redFlags')->where('evaluation_purpose', EvaluationPurpose::Operational->value)->get();
    expect($evaluations)->toHaveCount(2);

    foreach ($evaluations as $evaluation) {
        expect($evaluation->scores->sum('puntaje_obtenido'))->toBe((int) $evaluation->score)
            ->and($evaluation->scores->sum('puntaje_obtenido'))->toBe((int) $evaluation->score_final);
    }

    // Versión por fecha: 2024 → v1 (3 criterios), 2025 → v2 (2 criterios).
    $old = $evaluations->firstWhere(fn ($evaluation) => $evaluation->dteval->toDateString() === '2024-03-11');
    $new = $evaluations->firstWhere(fn ($evaluation) => $evaluation->dteval->toDateString() === '2025-06-11');
    expect($old->scores)->toHaveCount(3)
        ->and($new->scores)->toHaveCount(2);

    // Red flag, feedback y challenge en la fila 101.
    expect($old->has_redflag)->toBeTrue()
        ->and($old->redFlags)->toHaveCount(1)
        ->and($old->redFlags->first()->impact_value)->toBe(100);
    expect(Feedback::where('evaluation_id', $old->id)->where('obsfeed', 'Se conversó con el operador.')->exists())->toBeTrue();
    expect($old->callobs)->toContain('Challenge coord1');

    // Calibración: una sesión con dos participantes y dos evaluaciones.
    $session = CalibrationSession::where('code', 'like', 'CAL-LEG-%')->first();
    expect($session)->not->toBeNull()
        ->and($session->status->value)->toBe('completed');

    // Evaluador duplicado en la misma llamada: 3 evaluaciones, 2 participants únicos.
    $participants = CalibrationParticipant::where('calibration_session_id', $session->id)->get();
    expect($participants)->toHaveCount(2)
        ->and($participants->pluck('evaluation_id')->filter()->unique())->toHaveCount(2);

    $calibrationEvaluations = Evaluation::with('scores')->where('evaluation_purpose', EvaluationPurpose::Calibration->value)->get();
    expect($calibrationEvaluations)->toHaveCount(3);

    foreach ($calibrationEvaluations as $evaluation) {
        expect($evaluation->scores->sum('puntaje_obtenido'))->toBe((int) $evaluation->score);
    }
});

it('reutiliza empleados existentes con mismo email en vez de violar unicidad', function () {
    $existing = Employee::create([
        'employee_number' => 'EMP1',
        'username' => 'otro_usuario',
        'first_name' => 'Ana',
        'last_name' => 'Preexistente',
        'email' => 'aprueba@example.pa',
        'is_active' => true,
    ]);

    $stats = legacyImporter()->execute(legacyFixturePath(), ['people']);

    expect($stats['employees'])->toBe(2)
        ->and(Employee::where('email', 'aprueba@example.pa')->count())->toBe(1)
        ->and(Employee::where('username', 'otro_usuario')->exists())->toBeTrue();
});

it('el import legacy es idempotente', function () {
    legacyImporter()->execute(legacyFixturePath());
    $first = Evaluation::count();

    $stats = legacyImporter()->execute(legacyFixturePath());

    expect(Evaluation::count())->toBe($first)
        ->and($stats['skipped'])->toBeGreaterThan(0);
});

it('el dry-run cuenta sin escribir', function () {
    $stats = legacyImporter()->execute(legacyFixturePath(), [], null, true);

    expect($stats['evaluations'])->toBe(2)
        ->and($stats['sessions'])->toBe(1)
        ->and(Evaluation::count())->toBe(0);
});
