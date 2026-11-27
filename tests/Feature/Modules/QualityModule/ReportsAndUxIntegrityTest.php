<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Dashboard\BuildQualityDashboardAction;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FeedbackStatus;
use App\Modules\QualityModule\Livewire\EvaluationResult;
use App\Modules\QualityModule\Livewire\QualityDashboard;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Repositories\EloquentEvaluationRepository;
use App\Modules\QualityModule\Services\ReportService;
use Livewire\Livewire;

function f46Fixture(): array
{
    $queue = CallQueue::create([
        'name' => 'CSQ_F46_'.uniqid(),
        'is_active' => true,
        'is_quality_evaluable' => true,
    ]);

    $teamA = Team::create(['name' => 'Team F46 A']);
    $teamB = Team::create(['name' => 'Team F46 B']);

    $supervisorA = User::factory()->create();
    $supervisorA->assignRole(Role::findByName('quality-supervisor', 'web'));
    $supervisorA->givePermissionTo(Permission::findOrCreate('quality.dashboard.view', 'web'));
    $teamA->update(['supervisor_id' => $supervisorA->id]);

    $auditor = User::factory()->create();
    $auditor->assignRole(Role::findByName('auditor', 'web'));

    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('admin', 'web'));

    $empA = Employee::factory()->create(['team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['team_id' => $teamB->id]);

    return compact('queue', 'teamA', 'teamB', 'supervisorA', 'auditor', 'admin', 'empA', 'empB');
}

it('aplica scope organizacional en dashboard, alertas y opciones de filtro', function () {
    ['queue' => $queue, 'teamA' => $teamA, 'teamB' => $teamB, 'supervisorA' => $supervisorA, 'auditor' => $auditor, 'admin' => $admin, 'empA' => $empA, 'empB' => $empB] = f46Fixture();

    // Evaluación completada Team A (score 90)
    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 90,
        'score_final' => 90,
        'status' => EvaluationStatus::Completed,
        'feedback_status' => FeedbackStatus::Closed,
    ]);

    // Evaluación completada Team B (score 50, con redflag, feedback pendiente) + vencida Team B
    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empB->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 50,
        'score_final' => 50,
        'has_redflag' => true,
        'status' => EvaluationStatus::Completed,
        'feedback_status' => FeedbackStatus::None,
    ]);

    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empB->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'status' => EvaluationStatus::InProgress,
        'due_at' => now()->subDays(2),
    ]);

    $dashboardAction = app(BuildQualityDashboardAction::class);

    // Supervisor A solo ve Team A (completed=1, average=90.0, with_red_flags=0, overdue_count=0, alerts=[])
    $supData = $dashboardAction->execute([
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->endOfMonth()->toDateString(),
    ], $supervisorA);

    expect($supData['completed'])->toBe(1)
        ->and($supData['average'])->toBe(90.0)
        ->and($supData['with_red_flags'])->toBe(0)
        ->and($supData['overdue_count'])->toBe(0)
        ->and($supData['alerts'])->toBeEmpty();

    $supOptions = $dashboardAction->filterOptions($supervisorA);
    expect($supOptions['teams']->pluck('id'))->toContain($teamA->id)
        ->and($supOptions['teams']->pluck('id'))->not->toContain($teamB->id);

    // Auditor global ve ambos equipos (completed=2, average=70.0, overdue_count=1)
    $auditorData = $dashboardAction->execute([
        'date_from' => now()->startOfMonth()->toDateString(),
        'date_to' => now()->endOfMonth()->toDateString(),
    ], $auditor);

    expect($auditorData['completed'])->toBe(2)
        ->and($auditorData['average'])->toBe(70.0)
        ->and($auditorData['with_red_flags'])->toBe(1)
        ->and($auditorData['overdue_count'])->toBe(1)
        ->and($auditorData['alerts'])->not->toBeEmpty();

    Livewire::actingAs($supervisorA)
        ->test(QualityDashboard::class)
        ->assertOk()
        ->assertSee(now()->startOfMonth()->toDateString().' — '.now()->toDateString());
});

it('mantiene consistencia de score_final en ReportService, Repository y Dashboard excluyendo voided y calibracion', function () {
    ['queue' => $queue, 'admin' => $admin, 'empA' => $empA] = f46Fixture();

    // Completada operativa con score_final 80 (score legacy 95 distinto para verificar prioridad score_final)
    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 95,
        'score_final' => 80,
        'status' => EvaluationStatus::Completed,
    ]);

    // Anulada y Calibración NO deben afectar promedio
    $voided = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score_final' => 10,
        'status' => EvaluationStatus::Completed,
    ]);
    $voided->delete();

    Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Calibration,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score_final' => 20,
        'status' => EvaluationStatus::Completed,
    ]);

    $repoAvg = app(EloquentEvaluationRepository::class)->avgScoreByQueue($queue->id);
    $reportService = app(ReportService::class);
    $reportService->recalculateQueueAverages();
    $serviceAvg = $reportService->getQueueAverages()[$queue->id]['average'];
    $dashAvg = app(BuildQualityDashboardAction::class)->execute(['queue_id' => $queue->id])['average'];

    expect($repoAvg)->toBe(80.0)
        ->and($serviceAvg)->toBe(80.0)
        ->and($dashAvg)->toBe(80.0);
});

it('protege exportacion PDF de evaluacion por scope y permiso reports.export e incluye estado', function () {
    ['queue' => $queue, 'supervisorA' => $supervisorA, 'admin' => $admin, 'empA' => $empA, 'empB' => $empB] = f46Fixture();

    $evalA = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empA->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 88,
        'score_final' => 88,
        'status' => EvaluationStatus::Completed,
        'feedback_status' => FeedbackStatus::None,
    ]);

    $evalB = Evaluation::create([
        'queue_id' => $queue->id,
        'employee_id' => $empB->id,
        'evaluator_id' => $admin->id,
        'evaluation_purpose' => EvaluationPurpose::Operational,
        'dteval' => now()->toDateString(),
        'tmeval' => now()->toTimeString(),
        'score' => 70,
        'score_final' => 70,
        'status' => EvaluationStatus::Completed,
        'feedback_status' => FeedbackStatus::None,
    ]);

    // Supervisor A sin permiso reports.export no puede exportar su propia evaluación
    Livewire::actingAs($supervisorA)
        ->test(EvaluationResult::class, ['evaluation' => $evalA])
        ->call('exportPdf')
        ->assertForbidden();

    // Supervisor A ni siquiera con reports.export puede ver/exportar evalB de Team B
    $supervisorA->givePermissionTo(Permission::findOrCreate('reports.export', 'web'));

    Livewire::actingAs($supervisorA)
        ->test(EvaluationResult::class, ['evaluation' => $evalB])
        ->assertForbidden();

    // Admin con permiso exporta correctamente vía Livewire y la plantilla incluye Estado y Fecha
    Livewire::actingAs($admin)
        ->test(EvaluationResult::class, ['evaluation' => $evalA])
        ->call('exportPdf')
        ->assertFileDownloaded();

    $template = file_get_contents(app_path('Modules/QualityModule/Resources/Views/reports/evaluation.blade.php'));
    expect($template)->toContain('$evaluation->status->label()')
        ->and($template)->toContain('$evaluation->dteval?->format(\'d/m/Y\')');
});
