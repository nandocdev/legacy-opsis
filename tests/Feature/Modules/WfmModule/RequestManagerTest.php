<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Livewire\RequestManager;
use App\Modules\WfmModule\Models\LeaveRequest;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeRequestManagerFixtures(): array
{
    $managerUser = User::factory()->create();
    $managerUser->assignRole('operator');

    $team = Team::create(['name' => 'Team Manager']);

    $manager = Employee::factory()->create(['user_id' => $managerUser->id, 'team_id' => $team->id]);
    $agentUser = User::factory()->create();
    $agentUser->assignRole('operator');
    $agent = Employee::factory()->create(['user_id' => $agentUser->id, 'team_id' => $team->id, 'parent_id' => $manager->id]);

    return [$managerUser, $team, $manager, $agentUser, $agent];
}

function makeManagerLeave(int $employeeId, string $status = 'pending'): LeaveRequest
{
    return LeaveRequest::create([
        'employee_id' => $employeeId,
        'type' => 'cuatrimestral',
        'start_time' => now()->addDays(2)->setTime(8, 0),
        'end_time' => now()->addDays(2)->setTime(12, 0),
        'minutes' => 240,
        'status' => $status,
        'reason' => 'Motivo de prueba para manager',
    ]);
}

test('request manager renders unified tabs and header', function () {
    [$managerUser, $team] = makeRequestManagerFixtures();

    $this->actingAs($managerUser);

    Livewire::test(RequestManager::class)
        ->assertSet('tab', 'pendientes')
        ->assertSee('Solicitudes y Aprobaciones')
        ->assertSee('Pendientes')
        ->assertSee('Solicitudes')
        ->assertSee('Resumen y análisis');
});

test('manager sees subordinate pending leave in pendientes tray', function () {
    [$managerUser, $team, $manager, $agentUser, $agent] = makeRequestManagerFixtures();
    makeManagerLeave($agent->id);

    $this->actingAs($managerUser);

    Livewire::test(RequestManager::class)
        ->assertSee('Motivo de prueba para manager')
        ->call('setTab', 'solicitudes')
        ->assertSet('tab', 'solicitudes')
        ->assertSee('Motivo de prueba para manager');
});

test('manager can reject a subordinate pending leave with reason', function () {
    [$managerUser, $team, $manager, $agentUser, $agent] = makeRequestManagerFixtures();
    $leave = makeManagerLeave($agent->id);

    $this->actingAs($managerUser);

    Livewire::test(RequestManager::class)
        ->call('openDecision', 'leave', $leave->id, 'reject')
        ->set('decisionComment', 'Motivo de rechazo suficiente')
        ->call('confirmDecision')
        ->assertHasNoErrors();

    expect($leave->fresh()->status)->toBe('rejected');
});

test('detail modal exposes approve and revoke actions', function () {
    [$managerUser, $team, $manager, $agentUser, $agent] = makeRequestManagerFixtures();
    $leave = makeManagerLeave($agent->id);

    $this->actingAs($managerUser);

    Livewire::test(RequestManager::class)
        ->call('showDetail', 'leave', $leave->id)
        ->assertSee('Revocar')
        ->assertSet('selectedItem.id', $leave->id)
        ->call('openDecisionFromDetail', 'approve')
        ->assertSet('decisionKind', 'leave')
        ->assertSet('decisionId', $leave->id)
        ->assertSet('decisionAction', 'approve')
        ->assertSee('Puedes agregar un comentario opcional.');
});

test('manager can approve a leave without any comment', function () {
    [$managerUser, $team, $manager, $agentUser, $agent] = makeRequestManagerFixtures();
    $leave = makeManagerLeave($agent->id);

    $this->actingAs($managerUser);

    Livewire::test(RequestManager::class)
        ->call('openDecision', 'leave', $leave->id, 'approve')
        ->set('decisionComment', '')
        ->call('confirmDecision')
        ->assertHasNoErrors();

    expect($leave->fresh()->status)->toBe('approved');
});

test('operator without team scope only follows own requests', function () {
    [$managerUser, $team, $manager, $agentUser, $agent] = makeRequestManagerFixtures();
    makeManagerLeave($agent->id);
    makeManagerLeave($manager->id);

    $this->actingAs($agentUser);

    Livewire::test(RequestManager::class)
        ->call('setTab', 'solicitudes')
        ->assertSee('Motivo de prueba para manager');
});
