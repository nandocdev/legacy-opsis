<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Livewire\LeaveManagement;
use App\Modules\WfmModule\Models\LeaveRequest;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeLeaveEmployee(?int $parentId = null): array
{
    $user = User::factory()->create();
    $user->assignRole('operator');
    $employee = Employee::factory()->create(['user_id' => $user->id, 'parent_id' => $parentId]);

    return [$user, $employee];
}

function makeLeave(int $employeeId, string $status = 'pending'): LeaveRequest
{
    return LeaveRequest::create([
        'employee_id' => $employeeId,
        'type' => 'cuatrimestral',
        'start_time' => now()->addDays(2)->setTime(8, 0),
        'end_time' => now()->addDays(2)->setTime(16, 0),
        'minutes' => 480,
        'status' => $status,
        'reason' => 'Motivo de prueba para gestión',
    ]);
}

test('operator only sees own requests and has no management tabs', function () {
    [$user, $employee] = makeLeaveEmployee();
    [, $other] = makeLeaveEmployee();
    makeLeave($employee->id);
    makeLeave($other->id);

    $this->actingAs($user);

    Livewire::test(LeaveManagement::class)
        ->assertViewHas('canManage', false)
        ->assertSee('Motivo de prueba')
        ->call('setTab', 'pending')
        ->assertSet('tab', 'mine');
});

test('manager sees subordinate pending requests and can approve them', function () {
    [$managerUser, $manager] = makeLeaveEmployee();
    [, $subordinate] = makeLeaveEmployee($manager->id);
    $leave = makeLeave($subordinate->id);

    $this->actingAs($managerUser);

    Livewire::test(LeaveManagement::class)
        ->assertViewHas('canManage', true)
        ->call('setTab', 'pending')
        ->assertSet('tab', 'pending')
        ->assertSee('Motivo de prueba')
        ->call('openDecision', $leave->id, 'approve')
        ->set('decisionComment', 'Aprobado en prueba')
        ->call('confirmDecision')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'approved']);
    $this->assertDatabaseHas('leave_request_approvals', [
        'leave_request_id' => $leave->id,
        'status' => 'approved',
    ]);
});

test('manager cannot approve their own request', function () {
    [$managerUser, $manager] = makeLeaveEmployee();
    makeLeaveEmployee($manager->id);
    $own = makeLeave($manager->id);

    $this->actingAs($managerUser);

    Livewire::test(LeaveManagement::class)
        ->call('openDecision', $own->id, 'approve')
        ->call('confirmDecision')
        ->assertHasErrors(['decisionComment']);

    $this->assertDatabaseHas('leave_requests', ['id' => $own->id, 'status' => 'pending']);
});

test('operator can cancel own pending request', function () {
    [$user, $employee] = makeLeaveEmployee();
    $leave = makeLeave($employee->id);

    $this->actingAs($user);

    Livewire::test(LeaveManagement::class)
        ->call('cancelLeave', $leave->id);

    $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'cancelled']);
});
