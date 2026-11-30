<?php

declare(strict_types=1);

use App\Modules\AnalyticsModule\Models\DailyKpi;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OperationsModule\Livewire\ComparisonDashboard;
use App\Modules\OperationsModule\Models\QueueDailyMetric;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeSupervisorAction;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeSupervisorDTO;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use Livewire\Livewire;

function f52ComparisonFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-CMP-A', 'name' => 'Unidad A', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F52-CMP-B', 'name' => 'Unidad B', 'type' => 'unit',
    ]));

    $teamA = Team::create(['name' => 'Team F52 A', 'is_active' => true]);
    $teamB = Team::create(['name' => 'Team F52 B', 'is_active' => true]);

    $empA = Employee::factory()->create(['is_active' => true]);
    $empB = Employee::factory()->create(['is_active' => true]);
    $supA = Employee::factory()->create(['is_active' => true, 'is_manager' => true]);
    $supB = Employee::factory()->create(['is_active' => true, 'is_manager' => true]);

    foreach ([[$empA, $unitA], [$empB, $unitB], [$supA, $unitA], [$supB, $unitB]] as [$emp, $unit]) {
        app(AssignEmployeeToOrganizationalUnitAction::class)->execute(new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $emp->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01',
        ));
    }
    app(AssignEmployeeSupervisorAction::class)->execute(new AssignEmployeeSupervisorDTO(
        employeeId: $empA->id, supervisorEmployeeId: $supA->id, validFrom: '2026-01-01',
    ));
    app(AssignEmployeeSupervisorAction::class)->execute(new AssignEmployeeSupervisorDTO(
        employeeId: $empB->id, supervisorEmployeeId: $supB->id, validFrom: '2026-01-01',
    ));

    TeamMember::create(['team_id' => $teamA->id, 'employee_id' => $empA->id, 'joined_at' => '2026-01-01', 'is_active' => true]);
    TeamMember::create(['team_id' => $teamB->id, 'employee_id' => $empB->id, 'joined_at' => '2026-01-01', 'is_active' => true]);

    DailyKpi::create(['evaluation_date' => '2026-06-01', 'granularity' => 'team', 'dim_team_id' => $teamA->id, 'total_calls' => 10]);
    DailyKpi::create(['evaluation_date' => '2026-06-01', 'granularity' => 'team', 'dim_team_id' => $teamB->id, 'total_calls' => 99]);

    $queue = CallQueue::create(['name' => 'CSQ F52', 'is_active' => true]);
    QueueDailyMetric::create(['queue_id' => $queue->id, 'metric_date' => '2026-06-01', 'handled_calls' => 5, 'offered_calls' => 6]);

    $scopedA = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedA->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    $scopedB = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedB->id, 'organizational_unit_id' => $unitB->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    $unscoped = User::factory()->create(['is_active' => true]);
    $global = User::factory()->create(['is_active' => true]);
    $global->assignRole('admin');

    return compact('unitA', 'unitB', 'teamA', 'teamB', 'empA', 'empB', 'supA', 'supB', 'queue', 'scopedA', 'scopedB', 'unscoped', 'global');
}

it('C1-1: usuario con scope solo ve sus equipos y la manipulación de IDs no filtra datos ajenos', function () {
    $f = f52ComparisonFixture();

    $component = Livewire::actingAs($f['scopedA'])->test(ComparisonDashboard::class, ['dimension' => 'team']);
    $options = $component->viewData('options');

    expect($options->keys()->map('intval')->all())->toContain($f['teamA']->id)
        ->and($options->keys()->map('intval')->all())->not->toContain($f['teamB']->id);

    // Manipulación directa: seleccionar el equipo ajeno
    $component->set('selectedIds', [$f['teamB']->id]);
    $results = $component->viewData('results');

    expect($results)->not->toHaveKey($f['teamB']->id);
});

it('C1-2: usuario sin scope no ve opciones ni resultados en ninguna dimensión', function () {
    $f = f52ComparisonFixture();

    foreach (['team', 'queue', 'supervisor'] as $dimension) {
        $component = Livewire::actingAs($f['unscoped'])->test(ComparisonDashboard::class, ['dimension' => $dimension]);
        expect($component->viewData('options'))->toBeEmpty()
            ->and($component->viewData('results'))->toBeEmpty();
    }
});

it('C1-3: dimensión cola y supervisor respetan el scope; global conserva acceso', function () {
    $f = f52ComparisonFixture();

    $queuesScoped = Livewire::actingAs($f['scopedA'])->test(ComparisonDashboard::class, ['dimension' => 'queue']);
    expect($queuesScoped->viewData('options'))->toBeEmpty();

    $supScoped = Livewire::actingAs($f['scopedA'])->test(ComparisonDashboard::class, ['dimension' => 'supervisor']);
    $supOptions = $supScoped->viewData('options')->keys()->map('intval')->all();
    expect($supOptions)->toContain($f['supA']->id)
        ->and($supOptions)->not->toContain($f['supB']->id);

    // Manipulación: supervisor ajeno no produce datos
    $supScoped->set('selectedIds', [$f['supB']->id]);
    expect($supScoped->viewData('results'))->toBeEmpty();

    $globalTeams = Livewire::actingAs($f['global'])->test(ComparisonDashboard::class, ['dimension' => 'team']);
    expect($globalTeams->viewData('options')->keys()->map('intval')->all())
        ->toContain($f['teamA']->id, $f['teamB']->id);

    $globalQueues = Livewire::actingAs($f['global'])->test(ComparisonDashboard::class, ['dimension' => 'queue']);
    expect($globalQueues->viewData('options')->keys()->map('intval')->all())->toContain($f['queue']->id);
});
