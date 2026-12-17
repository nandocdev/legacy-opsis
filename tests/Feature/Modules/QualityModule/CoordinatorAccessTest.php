<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Services\QualityAccessService;
use App\Shared\Helpers\MenuHelper;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function coordinatorScopeSetup(): array
{
    $teamA = Team::create(['name' => 'Coord A '.uniqid(), 'is_active' => true]);
    $teamB = Team::create(['name' => 'Coord B '.uniqid(), 'is_active' => true]);

    $coordinator = User::factory()->create();
    $coordinator->assignRole(Role::findByName('coordinator', 'web'));
    Employee::factory()->create(['team_id' => $teamA->id, 'user_id' => $coordinator->id]);

    $evaluator = User::factory()->create();
    $agentA = Employee::factory()->create(['team_id' => $teamA->id]);
    $agentB = Employee::factory()->create(['team_id' => $teamB->id]);

    return compact('coordinator', 'evaluator', 'teamA', 'teamB', 'agentA', 'agentB');
}

function coordinatorEvaluationFor(Employee $agent, User $evaluator): Evaluation
{
    $evaluation = new Evaluation([
        'employee_id' => $agent->id,
        'evaluator_id' => $evaluator->id,
        'status' => EvaluationStatus::Completed->value,
    ]);
    $evaluation->setRelation('employee', $agent);

    return $evaluation;
}

function coordinatorFlattenRoutes(array $items, array &$flat = []): array
{
    foreach ($items as $item) {
        if (isset($item['route'])) {
            $flat[] = $item['route'];
        }
        if (isset($item['submenu'])) {
            coordinatorFlattenRoutes($item['submenu'], $flat);
        }
    }

    return $flat;
}

it('el coordinador no ve la sección Planificación en el menú', function () {
    ['coordinator' => $coordinator] = coordinatorScopeSetup();

    $items = MenuHelper::getSidebarItems($coordinator);
    $labels = collect($items)->pluck('label')->all();

    expect($labels)->not->toContain('Planificación');

    $routes = coordinatorFlattenRoutes($items->all());

    foreach ([
        'schedules.planning',
        'schedules.planning.board',
        'schedules.intraday-activities.manage',
        'schedules.shifts',
        'schedules.activity-types',
        'schedules.scheduled-activities',
        'schedules.operational-settings',
        'operations.forecast',
        'operations.staffing',
        'operations.capacity',
        'operations.shrinkage',
        'operations.scenarios',
    ] as $route) {
        expect($routes)->not->toContain($route);
    }
});

it('el coordinador conserva las entradas operativas de Calidad', function () {
    ['coordinator' => $coordinator] = coordinatorScopeSetup();

    $items = MenuHelper::getSidebarItems($coordinator);
    expect(collect($items)->pluck('label')->all())->toContain('Calidad');

    $calidad = collect($items)->firstWhere('label', 'Calidad');
    $subLabels = collect($calidad['submenu'])->pluck('label')->all();

    expect($subLabels)->toContain(
        'Panel de Calidad',
        'Inteligencia de Calidad',
        'Evaluaciones',
        'Calibración',
        'Coaching y Feedback',
    );
    expect($subLabels)->not->toContain('Administración de QA');
});

it('el director conserva la sección Planificación', function () {
    $director = User::factory()->create();
    $director->assignRole(Role::findByName('director', 'web'));

    $items = MenuHelper::getSidebarItems($director);

    expect(collect($items)->pluck('label')->all())->toContain('Planificación');
});

it('el coordinador ve a los empleados de su equipo y no a los de otros', function () {
    ['coordinator' => $coordinator, 'agentA' => $agentA, 'agentB' => $agentB] = coordinatorScopeSetup();

    $visibleIds = app(QualityAccessService::class)->employeesVisibleTo($coordinator)->pluck('id')->all();

    expect($visibleIds)->toContain($agentA->id)
        ->and($visibleIds)->not->toContain($agentB->id);
});

it('el coordinador puede ver evaluaciones de su equipo y no de otros equipos', function () {
    ['coordinator' => $coordinator, 'evaluator' => $evaluator, 'agentA' => $agentA, 'agentB' => $agentB] = coordinatorScopeSetup();

    expect($coordinator->can('view', coordinatorEvaluationFor($agentA, $evaluator)))->toBeTrue()
        ->and($coordinator->can('view', coordinatorEvaluationFor($agentB, $evaluator)))->toBeFalse();
});
